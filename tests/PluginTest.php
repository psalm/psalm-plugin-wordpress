<?php

namespace PsalmWordPress\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psalm\Config;
use Psalm\Internal\Analyzer\ProjectAnalyzer;
use Psalm\Internal\Provider\FileProvider;
use Psalm\Internal\Provider\Providers;
use Psalm\Plugin\RegistrationInterface;
use PsalmWordPress\Plugin;

#[CoversClass(Plugin::class)]
final class PluginTest extends TestCase
{
    #[Test]
    public function globals_of_the_user_are_kept(): void
    {
        $config = $this->loadConfig();
        $config->globals = ['$wp_version' => 'string|null'];

        (new Plugin())($this->createStub(RegistrationInterface::class));

        self::assertSame('string|null', $config->globals['$wp_version']);
        self::assertSame('wpdb', $config->globals['$wpdb']);
    }

    #[Test]
    public function no_globals_without_default_stubs(): void
    {
        $config = $this->loadConfig();
        $config->globals = [];

        (new Plugin())(
            $this->createStub(RegistrationInterface::class),
            new \SimpleXMLElement('<pluginClass><useDefaultStubs value="false" /></pluginClass>'),
        );

        self::assertSame([], $config->globals);
    }

    #[Test]
    public function second_initialization_keeps_nothing_of_the_first(): void
    {
        $this->loadConfig();
        $registration = $this->createStub(RegistrationInterface::class);
        $directory = dirname(__DIR__);

        (new Plugin())($registration, new \SimpleXMLElement(
            "<pluginClass><requireAllParams value=\"true\" /><hooks><file name=\"$directory/composer.json\" /></hooks></pluginClass>",
        ));
        self::assertTrue(Plugin::$requireAllParams);
        self::assertArrayHasKey('init', Plugin::$hooks);
        self::assertCount(1, Plugin::$parseErrors);

        (new Plugin())($registration, new \SimpleXMLElement(
            '<pluginClass><useDefaultStubs value="false" /><useDefaultHooks value="false" /></pluginClass>',
        ));
        self::assertFalse(Plugin::$requireAllParams);
        self::assertSame([], Plugin::$hooks);
        self::assertSame([], Plugin::$parseErrors);
    }

    #[Test]
    public function finds_stub_files_from_any_working_directory(): void
    {
        $this->loadConfig();
        $registration = new class implements RegistrationInterface {
            /** @var list<string> */
            public array $stubFiles = [];

            public function addStubFile(string $file_name): void
            {
                $this->stubFiles[] = $file_name;
            }

            public function registerHooksFromClass(string $handler): void {}
        };

        $cwd = (string) getcwd();
        chdir(sys_get_temp_dir());

        try {
            (new Plugin())($registration);

            self::assertNotEmpty($registration->stubFiles);
            self::assertSame($registration->stubFiles, array_values(array_filter($registration->stubFiles, 'is_file')));
            self::assertArrayHasKey('init', Plugin::$hooks);
        } finally {
            chdir($cwd);
        }
    }

    /**
     * The plugin reads and writes the Config instance of Psalm, and parses the types of the hooks,
     * which needs a ProjectAnalyzer instance.
     */
    private function loadConfig(): Config
    {
        $config = Config::loadFromXML(dirname(__DIR__), '<?xml version="1.0"?><psalm xmlns="https://getpsalm.org/schema/config" />');
        new ProjectAnalyzer($config, new Providers(new FileProvider()));

        return $config;
    }
}
