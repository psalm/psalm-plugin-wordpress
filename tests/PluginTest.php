<?php

namespace Psalm\WordPressPlugin\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psalm\Config;
use Psalm\Internal\Analyzer\ProjectAnalyzer;
use Psalm\Internal\Provider\FileProvider;
use Psalm\Internal\Provider\Providers;
use Psalm\Plugin\RegistrationInterface;
use Psalm\WordPressPlugin\Handler\HookCallHandler;
use Psalm\WordPressPlugin\Hooks\HookKind;
use Psalm\WordPressPlugin\Hooks\HookRegistry;
use Psalm\WordPressPlugin\Plugin;

#[CoversClass(Plugin::class)]
final class PluginTest extends TestCase
{
    /** @var list<string> */
    private array $hookFiles = [];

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

        (new Plugin())($registration, new \SimpleXMLElement('<pluginClass><requireAllParams value="true" /></pluginClass>'));
        self::assertTrue(HookCallHandler::$requireAllParams);
        self::assertNotNull(HookRegistry::find('init', HookKind::Action));

        (new Plugin())($registration, new \SimpleXMLElement(
            '<pluginClass><useDefaultStubs value="false" /><useDefaultHooks value="false" /></pluginClass>',
        ));
        self::assertFalse(HookCallHandler::$requireAllParams);
        self::assertNull(HookRegistry::find('init', HookKind::Action));
        self::assertNull(HookRegistry::find('the_content', HookKind::Filter));
    }

    #[Test]
    #[DataProvider('provideInvalidOptions')]
    public function wrong_option_value_stops_the_run(string $xml, string $message): void
    {
        $this->loadConfig();

        $this->expectExceptionMessage($message);
        (new Plugin())($this->createStub(RegistrationInterface::class), new \SimpleXMLElement("<pluginClass>$xml</pluginClass>"));
    }

    /** @return iterable<string, array{string, string}> */
    public static function provideInvalidOptions(): iterable
    {
        yield 'upper case' => ['<useDefaultStubs value="False" />', '"useDefaultStubs" in the config of the WordPress plugin must be "true" or "false", "False" given'];
        yield 'number' => ['<useDefaultHooks value="0" />', '"useDefaultHooks" in the config of the WordPress plugin must be "true" or "false", "0" given'];
        yield 'no value attribute' => ['<requireAllParams>true</requireAllParams>', '"requireAllParams" in the config of the WordPress plugin must be "true" or "false", no "value" attribute given'];
        yield 'attribute of a directory' => ['<hooks><directory name="' . __DIR__ . '" recursive="yes" /></hooks>', '"recursive" in the config of the WordPress plugin must be "true" or "false", "yes" given'];
    }

    #[Test]
    #[DataProvider('provideBrokenHookFiles')]
    public function broken_hook_file_stops_the_run(string $json, string $message): void
    {
        $file = $this->writeHookFile($json);

        $this->expectExceptionMessage("Invalid hook file \"$file\": $message");
        $this->loadHookFile($file);
    }

    /** @return iterable<string, array{string, string}> */
    public static function provideBrokenHookFiles(): iterable
    {
        yield 'no JSON' => ['<?php', 'Syntax error'];
        yield 'JSON of something else' => ['{"name": "acme/shop"}', 'it has no list of "hooks"'];
        yield 'no array' => ['"hooks"', 'it has no list of "hooks"'];
        yield 'incomplete hook' => [
            '{"hooks": [{"name": "acme_paid", "type": "action", "args": 0, "doc": {"tags": []}}, {"name": "acme_sent"}]}',
            'hooks[1] needs "name", "type", "args" and "doc" with "tags"',
        ];
    }

    #[Test]
    public function missing_or_broken_type_is_mixed(): void
    {
        $this->loadHookFile($this->writeHookFile(<<<'EOD'
            {"hooks": [{"name": "acme_paid", "type": "action", "args": 3, "doc": {"tags": [
                {"name": "param", "content": ""},
                {"name": "param", "content": "", "types": ["array{"]},
                {"name": "param", "content": "", "types": ["int"]}
            ]}}]}
            EOD));

        self::assertSame(['mixed', 'mixed', 'int'], array_map(strval(...), HookRegistry::find('acme_paid', HookKind::Action)?->types ?? []));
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
            self::assertNotNull(HookRegistry::find('init', HookKind::Action));
        } finally {
            chdir($cwd);
        }
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), $this->hookFiles);
    }

    private function writeHookFile(string $json): string
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'psalm-wp-hooks');
        $this->hookFiles[] = $file;
        file_put_contents($file, $json);

        return $file;
    }

    private function loadHookFile(string $file): void
    {
        $this->loadConfig();
        (new Plugin())($this->createStub(RegistrationInterface::class), new \SimpleXMLElement(
            "<pluginClass><useDefaultStubs value=\"false\" /><useDefaultHooks value=\"false\" /><hooks><file name=\"$file\" /></hooks></pluginClass>",
        ));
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
