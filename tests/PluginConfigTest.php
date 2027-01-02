<?php

namespace Psalm\WordPressPlugin\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psalm\Config;
use Psalm\WordPressPlugin\PluginConfig;

#[CoversClass(PluginConfig::class)]
final class PluginConfigTest extends TestCase
{
    /** The directory of psalm.xml. */
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/' . uniqid('psalm-wordpress-', true);
        mkdir($this->dir . '/hooks/shop/orders', 0777, true);
        foreach (['hooks/actions.json', 'hooks/hooks.json', 'hooks/other.json', 'hooks/shop/filters.json', 'hooks/shop/orders/actions.json'] as $file) {
            touch("$this->dir/$file");
        }

        symlink($this->dir . '/hooks/shop', $this->dir . '/hooks/shop/orders/loop');

        Config::loadFromXML($this->dir, '<?xml version="1.0"?><psalm xmlns="https://getpsalm.org/schema/config" />');
    }

    protected function tearDown(): void
    {
        unlink($this->dir . '/hooks/shop/orders/loop');
        array_map(unlink(...), [...glob($this->dir . '/hooks/*.json'), ...glob($this->dir . '/hooks/shop/*.json'), ...glob($this->dir . '/hooks/shop/orders/*.json')]);
        rmdir($this->dir . '/hooks/shop/orders');
        rmdir($this->dir . '/hooks/shop');
        rmdir($this->dir . '/hooks');
        rmdir($this->dir);
    }

    #[Test]
    public function no_options(): void
    {
        foreach ([null, new \SimpleXMLElement('<pluginClass />')] as $xml) {
            $config = PluginConfig::fromXml($xml);

            self::assertTrue($config->useDefaultStubs);
            self::assertTrue($config->useDefaultHooks);
            self::assertFalse($config->reportAllUnknownHooks);
            self::assertFalse($config->requireAllParams);
            self::assertSame([], $config->hookFiles);
            self::assertNull($config->minimumWordPressVersion);
        }
    }

    #[Test]
    public function minimum_version_has_no_patch_version(): void
    {
        self::assertSame('6.3', self::load('<minimumWordPressVersion value="6.3" />')->minimumWordPressVersion?->version);
        self::assertSame('6.3', self::load('<minimumWordPressVersion value="6.3.1" />')->minimumWordPressVersion?->version);
    }

    #[Test]
    #[DataProvider('provideInvalidOptions')]
    public function wrong_option_value_stops_the_run(string $xml, string $message): void
    {
        $this->expectExceptionMessage("The value of $message");
        self::load($xml);
    }

    /** @return iterable<string, array{string, string}> */
    public static function provideInvalidOptions(): iterable
    {
        yield 'upper case' => ['<useDefaultStubs value="False" />', '"useDefaultStubs" in the config of the WordPress plugin must be "true" or "false", "False" given'];
        yield 'number' => ['<useDefaultHooks value="0" />', '"useDefaultHooks" in the config of the WordPress plugin must be "true" or "false", "0" given'];
        yield 'no value attribute' => ['<requireAllParams>true</requireAllParams>', '"requireAllParams" in the config of the WordPress plugin must be "true" or "false", no "value" attribute given'];
        yield 'word' => ['<reportAllUnknownHooks value="yes" />', '"reportAllUnknownHooks" in the config of the WordPress plugin must be "true" or "false", "yes" given'];
        yield 'version without a minor' => ['<minimumWordPressVersion value="6" />', '"minimumWordPressVersion" in the config of the WordPress plugin must be a version such as "6.5", "6" given'];
        yield 'text after the version' => ['<minimumWordPressVersion value="6.3+" />', '"minimumWordPressVersion" in the config of the WordPress plugin must be a version such as "6.5", "6.3+" given'];
        yield 'no version' => ['<minimumWordPressVersion />', '"minimumWordPressVersion" in the config of the WordPress plugin must be a version such as "6.5", "" given'];
        yield 'attribute of a directory' => ['<hooks><directory name="hooks" recursive="yes" /></hooks>', '"recursive" in the config of the WordPress plugin must be "true" or "false", "yes" given'];
    }

    /**
     * @param list<string> $expected
     */
    #[Test]
    #[DataProvider('provideHooks')]
    public function finds_hook_files_beside_the_config(string $hooks, array $expected): void
    {
        $hooks = str_replace('{dir}', $this->dir, $hooks);

        self::assertSame(
            array_map(fn(string $file): string => "$this->dir/hooks/$file", $expected),
            self::load("<hooks>$hooks</hooks>")->hookFiles,
        );
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function provideHooks(): iterable
    {
        yield 'file' => ['<file name="hooks/other.json" />', ['other.json']];
        yield 'absolute path' => ['<file name="{dir}/hooks/other.json" />', ['other.json']];
        yield 'directory' => ['<directory name="hooks/" />', ['actions.json', 'hooks.json']];
        yield 'recursive directory' => ['<directory name="hooks" recursive="true" />', [
            'shop/orders/loop/filters.json',
            'shop/orders/actions.json',
            'shop/filters.json',
            'actions.json',
            'hooks.json',
        ]];
        yield 'the same file twice' => ['<file name="hooks/hooks.json" /><directory name="hooks" />', ['hooks.json', 'actions.json']];
    }

    #[Test]
    #[DataProvider('provideMissingPaths')]
    public function missing_path_stops_the_run(string $hooks, string $message): void
    {
        $this->expectExceptionMessage(sprintf($message, $this->dir));
        self::load("<hooks>$hooks</hooks>");
    }

    /** @return iterable<string, array{string, string}> */
    public static function provideMissingPaths(): iterable
    {
        yield 'file' => ['<file name="missing.json" />', 'Hook file "%s/missing.json" does not exist'];
        yield 'directory' => ['<directory name="missing/" />', 'Hook directory "%s/missing" does not exist'];
        yield 'file without a name' => ['<file />', 'Hook file "" does not exist'];
        yield 'directory without a name' => ['<directory />', 'Hook directory "" does not exist'];
    }

    private static function load(string $xml): PluginConfig
    {
        return PluginConfig::fromXml(new \SimpleXMLElement("<pluginClass>$xml</pluginClass>"));
    }
}
