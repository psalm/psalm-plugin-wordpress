<?php

namespace Psalm\WordPressPlugin\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psalm\Config;
use Psalm\Internal\Analyzer\ProjectAnalyzer;
use Psalm\Internal\Provider\FileProvider;
use Psalm\Internal\Provider\Providers;
use Psalm\Plugin\InitConfig;
use Psalm\Plugin\RegistrationInterface;
use Psalm\WordPressPlugin\Handler\HookCallHandler;
use Psalm\WordPressPlugin\Handler\StubDocblockHandler;
use Psalm\WordPressPlugin\Hooks\DeprecatedCoreHooks;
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

        $this->runPlugin('<requireAllParams value="true" /><reportAllUnknownHooks value="true" />');
        self::assertTrue(HookCallHandler::$requireAllParams);
        self::assertTrue(HookCallHandler::$reportAllUnknownHooks);
        self::assertNotNull(HookRegistry::find('init', HookKind::Action));
        self::assertNotNull(DeprecatedCoreHooks::getReplacement('allowed_block_types'));

        $this->runPlugin('<useDefaultStubs value="false" /><useDefaultHooks value="false" />');
        self::assertFalse(HookCallHandler::$requireAllParams);
        self::assertFalse(HookCallHandler::$reportAllUnknownHooks);
        self::assertNull(HookRegistry::find('init', HookKind::Action));
        self::assertNull(HookRegistry::find('the_content', HookKind::Filter));
        self::assertNull(HookRegistry::find('allowed_block_types', HookKind::Filter));
        self::assertNull(DeprecatedCoreHooks::getReplacement('allowed_block_types'));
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

    #[Test]
    public function configures_a_new_psalm_xml(): void
    {
        self::assertXmlStringEqualsXmlString(<<<'XML'
            <psalm
                xmlns="https://getpsalm.org/schema/config"
                errorLevel="4"
                findUnusedCode="false"
                allFunctionsGlobal="true"
                allConstantsGlobal="true"
                ensureOverrideAttribute="false"
                strictBinaryOperands="false"
            >
                <projectFiles>
                    <directory name="." />
                    <ignoreFiles allowMissingFiles="true">
                        <directory name="node_modules" />
                        <directory name="tests" />
                        <directory name="tools/psalm" />
                        <directory name="vendor" />
                        <directory name="**/vendor" />
                        <directory name="**/vendor*prefixed" />
                    </ignoreFiles>
                </projectFiles>
                <extraFiles allowMissingFiles="true">
                    <directory name="**/vendor" />
                    <directory name="**/vendor*prefixed" />
                    <ignoreFiles allowMissingFiles="true">
                        <directory name="node_modules" />
                        <directory name="tests" />
                        <directory name="tools/psalm" />
                        <directory name="vendor" />
                    </ignoreFiles>
                </extraFiles>
            </psalm>
            XML, $this->configureInit('.'));
    }

    #[Test]
    public function a_new_psalm_xml_ignores_no_wildcard_if_psalm_found_the_source(): void
    {
        $xml = $this->configureInit('src');

        self::assertStringContainsString('<directory name="."/>', $xml);
        self::assertStringContainsString('<directory name="tools/psalm"/>', $xml);
        self::assertStringNotContainsString('*', $xml);
    }

    #[Test]
    public function a_new_psalm_xml_keeps_the_extra_files_of_another_plugin(): void
    {
        $xml = $this->configureInit('.', '<extraFiles><directory name="stubs" /><ignoreFiles><directory name="build" /></ignoreFiles></extraFiles>');

        self::assertStringContainsString('<directory name="stubs"/>', $xml);
        self::assertStringContainsString('<directory name="build"/>', $xml);
        self::assertSame(1, substr_count($xml, '<extraFiles'));
        self::assertSame(2, substr_count($xml, '<ignoreFiles'));
    }

    private function configureInit(string $source, string $elements = ''): string
    {
        $xml = new \SimpleXMLElement(<<<XML
            <psalm xmlns="https://getpsalm.org/schema/config" errorLevel="4" findUnusedCode="true">
                <projectFiles>
                    <directory name="$source" />
                    <ignoreFiles></ignoreFiles>
                </projectFiles>
                $elements
            </psalm>
            XML);
        (new Plugin())->configureInit(new InitConfig($xml, dirname(__DIR__)));

        return (string) $xml->asXML();
    }

    /**
     * Psalm installed outside of the project loads the Plugin of the project, but its autoloader comes first.
     */
    #[Test]
    public function uses_no_class_of_another_installation(): void
    {
        $code = <<<'PHP'
            [, $root] = $argv;
            require $root . '/vendor/autoload.php';
            spl_autoload_register(static function (string $class): void {
                if (str_starts_with($class, 'Psalm\WordPressPlugin\\') && $class !== 'Psalm\WordPressPlugin\Plugin') {
                    exit("$class of another installation");
                }
            }, prepend: true);
            Psalm\Config::loadFromXML($root, '<psalm xmlns="https://getpsalm.org/schema/config" />');
            require_once $root . '/src/Plugin.php';
            $registration = new class implements Psalm\Plugin\RegistrationInterface {
                public function addStubFile(string $file_name): void {}
                public function registerHooksFromClass(string $handler): void {}
            };
            (new Psalm\WordPressPlugin\Plugin())($registration, new SimpleXMLElement('<pluginClass><useDefaultHooks value="false" /></pluginClass>'));
            echo 'own classes';
            PHP;

        self::assertSame('own classes', shell_exec(implode(' ', array_map(escapeshellarg(...), [PHP_BINARY, '-r', $code, dirname(__DIR__)]))));
    }

    #[Test]
    public function finds_the_default_hooks_from_any_working_directory(): void
    {
        $this->loadConfig();
        $cwd = (string) getcwd();
        chdir(sys_get_temp_dir());

        try {
            $this->runPlugin();
        } finally {
            chdir($cwd);
        }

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
