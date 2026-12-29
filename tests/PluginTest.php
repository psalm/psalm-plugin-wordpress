<?php

namespace Psalm\WordPressPlugin\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psalm\Config;
use Psalm\Internal\Analyzer\ProjectAnalyzer;
use Psalm\Internal\Provider\FileProvider;
use Psalm\Internal\Provider\Providers;
use Psalm\Plugin\RegistrationInterface;
use Psalm\WordPressPlugin\Handler\HookCallHandler;
use Psalm\WordPressPlugin\Handler\StubDocblockHandler;
use Psalm\WordPressPlugin\Hooks\HookKind;
use Psalm\WordPressPlugin\Hooks\HookRegistry;
use Psalm\WordPressPlugin\Plugin;
use Psalm\WordPressPlugin\Stubs;

#[CoversClass(Plugin::class)]
final class PluginTest extends TestCase
{
    #[Test]
    public function globals_of_the_user_are_kept(): void
    {
        $config = $this->loadConfig();
        $config->globals = ['$wp_version' => 'string|null'];

        $this->runPlugin();

        self::assertSame('string|null', $config->globals['$wp_version']);
        self::assertSame('wpdb', $config->globals['$wpdb']);
    }

    #[Test]
    public function no_globals_without_default_stubs(): void
    {
        $config = $this->loadConfig();
        $config->globals = [];

        $this->runPlugin('<useDefaultStubs value="false" />');

        self::assertSame([], $config->globals);
    }

    #[Test]
    public function second_initialization_keeps_nothing_of_the_first(): void
    {
        $this->loadConfig();

        $this->runPlugin('<requireAllParams value="true" />');
        self::assertTrue(HookCallHandler::$requireAllParams);
        self::assertNotNull(HookRegistry::find('init', HookKind::Action));

        $this->runPlugin('<useDefaultStubs value="false" /><useDefaultHooks value="false" />');
        self::assertFalse(HookCallHandler::$requireAllParams);
        self::assertNull(HookRegistry::find('init', HookKind::Action));
    }

    #[Test]
    public function loads_the_stubs_and_drops_docblock_issues_of_other_packages(): void
    {
        $this->loadConfig();
        $files = [];
        $registration = $this->createStub(RegistrationInterface::class);
        $registration->method('addStubFile')->willReturnCallback(static function (string $file) use (&$files): void {
            $files[] = $file;
        });

        $this->runPlugin(registration: $registration);

        self::assertSame([...Stubs::getVendorFiles(), ...Stubs::getOwnFiles()], $files);
        self::assertSame(Stubs::getVendorFiles(), array_keys(StubDocblockHandler::$stubFiles));
    }

    #[Test]
    public function hook_files_of_the_user_add_to_the_default_hooks(): void
    {
        $this->loadConfig();
        $file = (string) tempnam(sys_get_temp_dir(), 'psalm-wp-hooks');
        file_put_contents($file, '{"hooks": [{"name": "acme_paid", "type": "action", "args": 0, "doc": {"tags": []}}]}');

        try {
            $this->runPlugin("<hooks><file name=\"$file\" /></hooks>");
        } finally {
            unlink($file);
        }

        self::assertNotNull(HookRegistry::find('acme_paid', HookKind::Action));
        self::assertNotNull(HookRegistry::find('init', HookKind::Action));
    }

    private function runPlugin(string $options = '', ?RegistrationInterface $registration = null): void
    {
        (new Plugin())(
            $registration ?? $this->createStub(RegistrationInterface::class),
            new \SimpleXMLElement("<pluginClass>$options</pluginClass>"),
        );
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
