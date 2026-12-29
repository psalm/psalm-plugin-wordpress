<?php

namespace PsalmWordPress\Tests;

use Composer\Autoload\ClassLoader;
use Psalm\Plugin\RegistrationInterface;
use PsalmWordPress\Plugin;

class PackageLookupTest extends BaseTestCase
{
    public function testUsesThePackagesInstalledWithThePlugin(): void
    {
        $other_vendor = sys_get_temp_dir() . '/' . uniqid('psalm-wordpress-', true);
        $package = [ 'install_path' => $other_vendor, 'dev_requirement' => false ];
        $installed = [
            'root' => [ 'name' => 'other/project' ],
            'versions' => [
                'humanmade/psalm-plugin-wordpress' => $package,
                'php-stubs/wordpress-stubs' => $package,
                'php-stubs/wordpress-globals' => $package,
                'php-stubs/wp-cli-stubs' => $package,
            ],
        ];
        mkdir($other_vendor . '/composer', 0777, true);
        file_put_contents($other_vendor . '/composer/installed.php', '<?php return ' . var_export($installed, true) . ';');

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
        $loader = new ClassLoader($other_vendor);
        $loader->register(true);

        try {
            (new Plugin())($registration, new \SimpleXMLElement('<pluginClass><useDefaultHooks value="false" /></pluginClass>'));

            $this->assertCount(9, $registration->stubFiles);
            $this->assertSame([], array_filter(
                $registration->stubFiles,
                static fn(string $file): bool => ! str_starts_with($file, dirname(__DIR__, 2)),
            ));
        } finally {
            $loader->unregister();
            unlink($other_vendor . '/composer/installed.php');
            rmdir($other_vendor . '/composer');
            rmdir($other_vendor);
        }
    }
}
