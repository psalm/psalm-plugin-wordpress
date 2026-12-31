<?php

namespace Psalm\WordPressPlugin;

use Psalm\Config;
use Psalm\Plugin\InitConfig;
use Psalm\Plugin\PluginEntryPointInterface;
use Psalm\Plugin\PluginInitConfigInterface;
use Psalm\Plugin\RegistrationInterface;
use Psalm\WordPressPlugin\Handler\DynamicPropertyHandler;
use Psalm\WordPressPlugin\Handler\HookCallHandler;
use Psalm\WordPressPlugin\Handler\HookCollector;
use Psalm\WordPressPlugin\Handler\IncludeHandler;
use Psalm\WordPressPlugin\Handler\ListPluckHandler;
use Psalm\WordPressPlugin\Handler\ParameterNameHandler;
use Psalm\WordPressPlugin\Handler\ParseArgsHandler;
use Psalm\WordPressPlugin\Handler\ParseUrlHandler;
use Psalm\WordPressPlugin\Handler\PolyfillHandler;
use Psalm\WordPressPlugin\Handler\PrivateFunctionHandler;
use Psalm\WordPressPlugin\Handler\RestRouteHandler;
use Psalm\WordPressPlugin\Handler\ShortcodeTaintHandler;
use Psalm\WordPressPlugin\Handler\StubDocblockHandler;
use Psalm\WordPressPlugin\Handler\TemplateScopeHandler;
use Psalm\WordPressPlugin\Handler\WpdbHandler;
use Psalm\WordPressPlugin\Handler\WpQueryHandler;
use Psalm\WordPressPlugin\Hooks\HookFile;
use Psalm\WordPressPlugin\Hooks\HookRegistry;

/** @api */
final class Plugin implements PluginEntryPointInterface, PluginInitConfigInterface
{
    private const HANDLERS = [
        HookCallHandler::class,
        HookCollector::class,
        IncludeHandler::class,
        ParseUrlHandler::class,
        RestRouteHandler::class,
        TemplateScopeHandler::class,
    ];

    /** They complete the default stubs, and could contradict the ones of the user. */
    private const DEFAULT_STUBS_HANDLERS = [
        DynamicPropertyHandler::class,
        ListPluckHandler::class,
        ParameterNameHandler::class,
        ParseArgsHandler::class,
        PolyfillHandler::class,
        PrivateFunctionHandler::class,
        ShortcodeTaintHandler::class,
        StubDocblockHandler::class,
        WpdbHandler::class,
        WpQueryHandler::class,
    ];

    #[\Override]
    public function __invoke(RegistrationInterface $registration, ?\SimpleXMLElement $config = null): void
    {
        spl_autoload_register([ self::class, 'loadClass' ], prepend: true);

        // e.g. psalm-plugin added the new class name next to the old one with options
        if ($config === null && PluginConfig::hasEntryWithOptions()) {
            return;
        }

        $options = PluginConfig::fromXml($config);

        if ($options->useDefaultStubs) {
            $vendor_stubs = Stubs::getVendorFiles();
            foreach ([ ...$vendor_stubs, ...Stubs::getOwnFiles() ] as $file) {
                $registration->addStubFile($file);
            }

            StubDocblockHandler::$stubFiles = array_fill_keys($vendor_stubs, true);
            Config::getInstance()->globals += Stubs::GLOBALS;
        }

        HookRegistry::reset();
        HookCallHandler::$reportAllUnknownHooks = $options->reportAllUnknownHooks;
        HookCallHandler::$requireAllParams = $options->requireAllParams;
        if ($options->useDefaultHooks) {
            $directory = PackageDirectory::get('wp-hooks/wordpress-core') . '/hooks';
            HookFile::load($directory . '/actions.json');
            HookFile::load($directory . '/filters.json');
        }

        foreach ($options->hookFiles as $file) {
            HookFile::load($file);
        }

        foreach ([ ...self::HANDLERS, ...($options->useDefaultStubs ? self::DEFAULT_STUBS_HANDLERS : []) ] as $handler) {
            class_exists($handler); // registration does not autoload
            $registration->registerHooksFromClass($handler);
        }
    }

    /**
     * The settings that fit WordPress code. README.md explains them.
     */
    #[\Override]
    public function configureInit(InitConfig $init): void
    {
        $init->set('allFunctionsGlobal', true);
        $init->set('allConstantsGlobal', true);
        $init->set('findUnusedCode', false);
        $init->set('ensureOverrideAttribute', false);
        $init->set('strictBinaryOperands', false);

        // The main file of a plugin and the templates of a theme are in the root, also if there is a src directory.
        $init->addProjectFiles([ '.' ]);
        $init->addIgnoreFiles([ 'node_modules', 'tests', 'tools/psalm', 'vendor' ]);
    }

    /**
     * Loads a class of this installation of the plugin. Psalm installed outside of the project takes this file from the
     * project, but its own autoloader would find the other classes in its own copy of the plugin, maybe another version.
     */
    private static function loadClass(string $class): void
    {
        if (str_starts_with($class, __NAMESPACE__ . '\\')) {
            $file = __DIR__ . '/' . strtr(substr($class, strlen(__NAMESPACE__) + 1), '\\', '/') . '.php';
            if (is_file($file)) {
                require_once $file;
            }
        }
    }
}
