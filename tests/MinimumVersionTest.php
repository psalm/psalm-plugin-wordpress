<?php

namespace Psalm\WordPressPlugin\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psalm\WordPressPlugin\MinimumVersion;

#[CoversClass(MinimumVersion::class)]
final class MinimumVersionTest extends TestCase
{
    /** @param array<string, string> $files */
    #[Test]
    #[DataProvider('provideProjects')]
    public function reads_the_version_of_the_only_plugin_or_theme(array $files, ?string $version, ?string $source = null): void
    {
        $dir = sys_get_temp_dir() . '/' . uniqid('psalm-wordpress-', true) . '[2]';
        mkdir($dir);
        foreach ($files as $name => $text) {
            file_put_contents("$dir/$name", $text);
        }

        $minimum = MinimumVersion::find($dir);
        foreach ($files as $name => $_) {
            unlink("$dir/$name");
        }

        rmdir($dir);

        self::assertSame([$version, $source], [$minimum?->version, $minimum?->source]);
    }

    #[Test]
    public function skips_a_file_that_cannot_be_read(): void
    {
        $dir = sys_get_temp_dir() . '/' . uniqid('psalm-wordpress-', true);
        mkdir($dir);
        file_put_contents("$dir/shop.php", "<?php\n/*\nPlugin Name: Shop\nRequires at least: 6.3\n*/\n");
        file_put_contents("$dir/secret.php", "<?php\n");
        chmod("$dir/secret.php", 0);

        $minimum = MinimumVersion::find($dir);
        array_map(unlink(...), glob("$dir/*"));
        rmdir($dir);

        self::assertSame('6.3', $minimum?->version);
    }

    /** @return iterable<string, array{0: array<string, string>, 1: ?string, 2?: string}> */
    public static function provideProjects(): iterable
    {
        $plugin = "<?php\n/**\n * Plugin Name: Shop\n */\n";
        $with_version = "<?php\n/*\nPlugin Name: Shop\nRequires at least: 6.3.1\n*/\n";

        yield 'plugin' => [['shop.php' => $with_version, 'uninstall.php' => "<?php\n", 'readme.txt' => 'Requires at least: 5.0'], '6.3', 'shop.php'];
        yield 'theme' => [['style.css' => "/*\nTheme Name: Shop\nRequires at least: 6.4\n*/", 'functions.php' => "<?php\n"], '6.4', 'style.css'];
        yield 'readme.txt' => [['shop.php' => $plugin, 'README.txt' => "=== Shop ===\r\nRequires at least: 4.0 or higher\r\n"], '4.0', 'README.txt'];
        yield 'empty version' => [['shop.php' => str_replace('6.3.1', '', $with_version), 'readme.txt' => 'Requires at least: 5.0'], '5.0', 'readme.txt'];
        yield 'empty name' => [['shop.php' => str_replace('Shop', '', $with_version)], null];
        yield 'several plugins' => [['a.php' => $with_version, 'b.php' => $with_version], null];
        yield 'readme.txt of a library' => [['readme.txt' => 'Requires at least: 5.0'], null];
        yield 'unreadable version' => [['shop.php' => str_replace('6.3.1', 'latest', $with_version), 'readme.txt' => 'Requires at least: 5.0'], null];
        yield 'no version' => [['shop.php' => $plugin], null];
    }
}
