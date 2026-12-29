<?php

namespace Psalm\WordPressPlugin\Tests;

use Composer\Autoload\ClassLoader;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psalm\Config;
use Psalm\Plugin\RegistrationInterface;
use Psalm\WordPressPlugin\Handler\StubDocblockHandler;
use Psalm\WordPressPlugin\Plugin;

#[CoversClass(Plugin::class)]
final class PackageLookupTest extends TestCase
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
        array_map(unlink(...), [...glob($this->otherVendor . '/*.php'), $this->otherVendor . '/composer/installed.php']);
        rmdir($this->otherVendor . '/composer');
        rmdir($this->otherVendor);
    }

    #[Test]
    public function uses_the_packages_installed_with_the_plugin(): void
    {
        $stubFiles = $this->registerStubs(['acme/metapackage' => null] + array_fill_keys([
            'psalm/plugin-wordpress',
            'php-stubs/wordpress-stubs',
            'php-stubs/wordpress-globals',
            'php-stubs/wp-cli-stubs',
            'php-stubs/wordpress-tests-stubs',
            'php-stubs/woocommerce-stubs',
            'php-stubs/acf-pro-stubs',
        ], $this->otherVendor));

        self::assertNotEmpty($stubFiles);
        self::assertSame([], array_filter(
            $stubFiles,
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

        $previous = StubDocblockHandler::$stubFiles;
        try {
            $stubFiles = $this->registerStubs([
                $pluginName => dirname(__DIR__),
                'php-stubs/wordpress-stubs' => $vendor . 'wordpress-stubs',
                'php-stubs/wordpress-globals' => $vendor . 'wordpress-globals',
                'php-stubs/wp-cli-stubs' => $vendor . 'wp-cli-stubs',
                'php-stubs/woocommerce-stubs' => $this->otherVendor,
                'php-stubs/acf-pro-stubs' => $this->otherVendor,
            ]);
            $silenced = StubDocblockHandler::$stubFiles;
        } finally {
            StubDocblockHandler::$stubFiles = $previous;
        }

        $directory = realpath($this->otherVendor) . DIRECTORY_SEPARATOR;
        $expected = array_map(static fn(string $name): string => $directory . $name, $names);
        self::assertEqualsCanonicalizing($expected, array_values(array_filter(
            $stubFiles,
            static fn(string $file): bool => str_starts_with($file, $directory),
        )));
        self::assertSame([], array_diff($expected, array_keys($silenced)));
    }

    /**
     * Runs the plugin with one more Composer installation in the process.
     *
     * @param array<string, ?string> $packages install paths by package name, null for a metapackage
     * @return list<string> the registered stub files
     */
    private function registerStubs(array $packages): array
    {
        $installed = [
            'root' => ['name' => 'other/project'],
            'versions' => array_map(
                static fn(?string $path): array => ['install_path' => $path, 'dev_requirement' => false],
                $packages,
            ),
        ];
        file_put_contents($this->otherVendor . '/composer/installed.php', '<?php return ' . var_export($installed, true) . ';');

        $registration = new class implements RegistrationInterface {
            /** @var list<string> */
            public array $stubFiles = [];

            public function addStubFile(string $file_name): void
            {
                $this->stubFiles[] = $file_name;
            }

            public function registerHooksFromClass(string $handler): void {}
        };

        // Prepended, as the autoloader of a Psalm installed outside of the project is.
        $loader = new ClassLoader($this->otherVendor);
        $loader->register(true);

        try {
            (new Plugin())($registration, new \SimpleXMLElement('<pluginClass><useDefaultHooks value="false" /></pluginClass>'));
        } finally {
            $loader->unregister();
        }

        return $registration->stubFiles;
    }
}
