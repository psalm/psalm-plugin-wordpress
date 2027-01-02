<?php

namespace Psalm\WordPressPlugin;

use Psalm\Config;
use Psalm\Plugin\InitConfig;
use Psalm\Plugin\PluginEntryPointInterface;
use Psalm\Plugin\PluginInitConfigInterface;
use Psalm\Plugin\RegistrationInterface;
use Psalm\WordPressPlugin\Handler\DynamicPropertyHandler;
use Psalm\WordPressPlugin\Handler\GlobalTypeHandler;
use Psalm\WordPressPlugin\Handler\HookCallHandler;
use Psalm\WordPressPlugin\Handler\HookCollector;
use Psalm\WordPressPlugin\Handler\IncludeHandler;
use Psalm\WordPressPlugin\Handler\LegacyArgumentsHandler;
use Psalm\WordPressPlugin\Handler\ListPluckHandler;
use Psalm\WordPressPlugin\Handler\ListTableItemHandler;
use Psalm\WordPressPlugin\Handler\ParameterNameHandler;
use Psalm\WordPressPlugin\Handler\ParameterTypeHandler;
use Psalm\WordPressPlugin\Handler\ParseArgsHandler;
use Psalm\WordPressPlugin\Handler\ParseUrlHandler;
use Psalm\WordPressPlugin\Handler\PolyfillHandler;
use Psalm\WordPressPlugin\Handler\PrivateFunctionHandler;
use Psalm\WordPressPlugin\Handler\RequiresNewerWordPressHandler;
use Psalm\WordPressPlugin\Handler\RestRouteHandler;
use Psalm\WordPressPlugin\Handler\ShortcodeTaintHandler;
use Psalm\WordPressPlugin\Handler\StubDocblockHandler;
use Psalm\WordPressPlugin\Handler\TemplateScopeHandler;
use Psalm\WordPressPlugin\Handler\WpdbHandler;
use Psalm\WordPressPlugin\Handler\WpdbPrepareHandler;
use Psalm\WordPressPlugin\Handler\WpQueryHandler;
use Psalm\WordPressPlugin\Hooks\DeprecatedCoreHooks;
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
        WpdbPrepareHandler::class,
    ];

    /** They complete the default stubs, and could contradict the ones of the user. */
    private const DEFAULT_STUBS_HANDLERS = [
        GlobalTypeHandler::class,
        DynamicPropertyHandler::class,
        LegacyArgumentsHandler::class,
        ListPluckHandler::class,
        ListTableItemHandler::class,
        ParameterTypeHandler::class,
        ParameterNameHandler::class,
        ParseArgsHandler::class,
        PolyfillHandler::class,
        PrivateFunctionHandler::class,
        RequiresNewerWordPressHandler::class,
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
            $psalm_config = Config::getInstance();
            // a type of psalm.xml stays sure. "+=", as the plugin can be there twice and the second entry adds nothing
            GlobalTypeHandler::$globals += array_diff_key(Stubs::GLOBALS, $psalm_config->globals);
            $psalm_config->globals += Stubs::GLOBALS;
        }

        HookRegistry::reset();
        DeprecatedCoreHooks::reset();
        HookCallHandler::$reportAllUnknownHooks = $options->reportAllUnknownHooks;
        HookCallHandler::$requireAllParams = $options->requireAllParams;
        RequiresNewerWordPressHandler::$minimum = $options->minimumWordPressVersion ?? MinimumVersion::find(Config::getInstance()->base_dir);
        if ($options->useDefaultHooks) {
            // first: the types of an older wp-hooks/wordpress-core that still has some of them win
            DeprecatedCoreHooks::load();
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

        // without a directory in the command, Psalm lists src or the autoload directories
        $sources = [];
        foreach ($init->xml->projectFiles->directory ?? [] as $directory) {
            $sources[] = (string) $directory['name'];
        }

        $ignored = [ 'node_modules', 'tests', 'tools/psalm', 'vendor' ];
        $init->addProjectFiles([ '.' ]); // the main file of a plugin is in the root
        $init->addIgnoreFiles($ignored);

        // Psalm rejects all settings if a wildcard could hide a part of the directories it listed
        if (array_diff($sources, [ '.' ]) === []) {
            $libraries = [ '**/vendor', '**/vendor*prefixed' ];
            $init->addIgnoreFiles($libraries);

            // Psalm only reads these files, so that the code that uses them can be checked
            $extra_files = $init->xml->extraFiles[0] ?? $init->xml->addChild('extraFiles');
            self::addDirectories($extra_files, $libraries);
            self::addDirectories($extra_files->ignoreFiles[0] ?? $extra_files?->addChild('ignoreFiles'), $ignored);
        }
    }

    /**
     * @param list<string> $directories
     */
    private static function addDirectories(?\SimpleXMLElement $section, array $directories): void
    {
        if ($section !== null) {
            $section['allowMissingFiles'] = 'true';
            foreach ($directories as $directory) {
                $section->addChild('directory')?->addAttribute('name', $directory);
            }
        }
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
