<?php

namespace PsalmWordPress\Tests;

use PHPUnit\Framework\TestCase;
use Psalm\Config;
use Psalm\Internal\Analyzer\ProjectAnalyzer;
use Psalm\Internal\Provider\FileProvider;
use Psalm\Internal\Provider\Providers;
use Psalm\Plugin\RegistrationInterface;
use PsalmWordPress\Plugin;

class PluginTest extends TestCase
{
    public function testGlobalsOfTheUserAreKept(): void
    {
        $config = $this->loadConfig();
        $config->globals = ['$wp_version' => 'string|null'];

        (new Plugin())($this->createStub(RegistrationInterface::class));

        self::assertSame('string|null', $config->globals['$wp_version']);
        self::assertSame('wpdb', $config->globals['$wpdb']);
    }

    public function testNoGlobalsWithoutDefaultStubs(): void
    {
        $config = $this->loadConfig();
        $config->globals = [];

        (new Plugin())(
            $this->createStub(RegistrationInterface::class),
            new \SimpleXMLElement('<pluginClass><useDefaultStubs value="false" /></pluginClass>'),
        );

        self::assertSame([], $config->globals);
    }

    public function testFindsStubFilesFromAnyWorkingDirectory(): void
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
        $hooks = Plugin::$hooks;
        Plugin::$hooks = [];
        chdir(sys_get_temp_dir());

        try {
            (new Plugin())($registration);

            self::assertCount(11, array_filter($registration->stubFiles, 'is_file'));
            self::assertArrayHasKey('init', Plugin::$hooks);
        } finally {
            chdir($cwd);
            Plugin::$hooks = $hooks;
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
