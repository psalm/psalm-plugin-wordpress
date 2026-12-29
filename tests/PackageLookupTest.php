<?php

namespace PsalmWordPress\Tests;

use Composer\Autoload\ClassLoader;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psalm\Config;
use Psalm\Plugin\RegistrationInterface;
use PsalmWordPress\Plugin;

#[CoversClass(Plugin::class)]
final class PackageLookupTest extends TestCase
{
    private string $otherVendor;

    protected function setUp(): void
    {
        Config::loadFromXML(dirname(__DIR__), '<?xml version="1.0"?><psalm xmlns="https://getpsalm.org/schema/config" />');

        $this->otherVendor = sys_get_temp_dir() . '/' . uniqid('psalm-wordpress-', true);
        $package = ['install_path' => $this->otherVendor, 'dev_requirement' => false];
        $installed = [
            'root' => ['name' => 'other/project'],
            'versions' => [
                'humanmade/psalm-plugin-wordpress' => $package,
                'php-stubs/wordpress-stubs' => $package,
                'php-stubs/wordpress-globals' => $package,
                'php-stubs/wp-cli-stubs' => $package,
            ],
        ];
        mkdir($this->otherVendor . '/composer', 0777, true);
        file_put_contents($this->otherVendor . '/composer/installed.php', '<?php return ' . var_export($installed, true) . ';');
    }

    protected function tearDown(): void
    {
        unlink($this->otherVendor . '/composer/installed.php');
        rmdir($this->otherVendor . '/composer');
        rmdir($this->otherVendor);
    }

    #[Test]
    public function uses_the_packages_installed_with_the_plugin(): void
    {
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

        self::assertNotEmpty($registration->stubFiles);
        self::assertSame([], array_filter(
            $registration->stubFiles,
            static fn(string $file): bool => ! str_starts_with($file, dirname(__DIR__)),
        ));
    }
}
