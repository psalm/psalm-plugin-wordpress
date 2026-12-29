<?php

namespace Psalm\WordPressPlugin\Tests;

use Composer\Autoload\ClassLoader;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psalm\Config;
use Psalm\WordPressPlugin\PackageDirectory;
use Psalm\WordPressPlugin\Stubs;

#[CoversClass(Stubs::class)]
#[CoversClass(PackageDirectory::class)]
final class StubsTest extends TestCase
{
    private string $otherVendor;

    protected function setUp(): void
    {
        Config::loadFromXML(dirname(__DIR__), '<?xml version="1.0"?><psalm xmlns="https://getpsalm.org/schema/config" />');

        $this->otherVendor = sys_get_temp_dir() . '/' . uniqid('psalm-wordpress-', true);
        mkdir($this->otherVendor . '/composer', 0777, true);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), [...glob($this->otherVendor . '/*.php'), ...glob($this->otherVendor . '/composer/*.php')]);
        rmdir($this->otherVendor . '/composer');
        rmdir($this->otherVendor);
    }

    #[Test]
    public function finds_the_files_from_any_working_directory(): void
    {
        $cwd = (string) getcwd();
        chdir(sys_get_temp_dir());

        try {
            $files = [...Stubs::getVendorFiles(), ...Stubs::getOwnFiles()];

            self::assertNotEmpty($files);
            self::assertSame($files, array_values(array_filter($files, is_file(...))));
        } finally {
            chdir($cwd);
        }
    }

    /**
     * Psalm installed outside of the project loads the Plugin of the project, but finds its own copy of the other classes.
     */
    #[Test]
    public function belongs_to_the_plugin_that_psalm_loaded(): void
    {
        copy(dirname(__DIR__) . '/src/Plugin.php', $this->otherVendor . '/composer/Plugin.php');
        $code = 'require $argv[1]; require $argv[2]; echo ' . PackageDirectory::class . '::ofPlugin();';

        $directory = shell_exec(implode(' ', array_map(escapeshellarg(...), [
            PHP_BINARY, '-r', $code, dirname(__DIR__) . '/vendor/autoload.php', $this->otherVendor . '/composer/Plugin.php',
        ])));

        self::assertSame(realpath($this->otherVendor), $directory);
    }

    #[Test]
    public function uses_the_packages_installed_with_the_plugin(): void
    {
        $files = $this->getVendorFilesWith(['acme/metapackage' => null] + array_fill_keys([
            'psalm/plugin-wordpress',
            'php-stubs/wordpress-stubs',
            'php-stubs/wordpress-globals',
            'php-stubs/wp-cli-stubs',
            'php-stubs/wordpress-tests-stubs',
            'php-stubs/woocommerce-stubs',
            'php-stubs/acf-pro-stubs',
        ], $this->otherVendor));

        self::assertNotEmpty($files);
        self::assertSame([], array_filter(
            $files,
            static fn(string $file): bool => ! str_starts_with($file, dirname(__DIR__)),
        ));
    }

    #[Test]
    #[TestWith(['psalm/plugin-wordpress'])]
    #[TestWith(['humanmade/psalm-plugin-wordpress'])]
    public function loads_the_optional_stubs_that_are_installed(string $pluginName): void
    {
        $vendor = dirname(__DIR__) . '/vendor/php-stubs/';
        $names = ['woocommerce-stubs.php', 'woocommerce-packages-stubs.php', 'acf-pro-stubs.php'];
        foreach ($names as $name) {
            touch($this->otherVendor . '/' . $name);
        }

        $files = $this->getVendorFilesWith([
            $pluginName => dirname(__DIR__),
            'php-stubs/wordpress-stubs' => $vendor . 'wordpress-stubs',
            'php-stubs/wordpress-globals' => $vendor . 'wordpress-globals',
            'php-stubs/wp-cli-stubs' => $vendor . 'wp-cli-stubs',
            'php-stubs/woocommerce-stubs' => $this->otherVendor,
            'php-stubs/acf-pro-stubs' => $this->otherVendor,
        ]);

        $directory = realpath($this->otherVendor) . DIRECTORY_SEPARATOR;
        self::assertEqualsCanonicalizing(
            array_map(static fn(string $name): string => $directory . $name, $names),
            array_values(array_filter($files, static fn(string $file): bool => str_starts_with($file, $directory))),
        );
    }

    /**
     * The stub files that the plugin finds with one more Composer installation in the process.
     *
     * @param array<string, ?string> $packages install paths by package name, null for a metapackage
     * @return list<string>
     */
    private function getVendorFilesWith(array $packages): array
    {
        $installed = [
            'root' => ['name' => 'other/project'],
            'versions' => array_map(
                static fn(?string $path): array => ['install_path' => $path, 'dev_requirement' => false],
                $packages,
            ),
        ];
        file_put_contents($this->otherVendor . '/composer/installed.php', '<?php return ' . var_export($installed, true) . ';');

        // Prepended, as the autoloader of a Psalm installed outside of the project is.
        $loader = new ClassLoader($this->otherVendor);
        $loader->register(true);

        try {
            return Stubs::getVendorFiles();
        } finally {
            $loader->unregister();
        }
    }
}
