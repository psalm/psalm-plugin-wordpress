<?php

namespace Psalm\WordPressPlugin;

use Composer\InstalledVersions;
use Psalm\Config;
use Psalm\Plugin\PluginEntryPointInterface;
use Psalm\Plugin\RegistrationInterface;
use Psalm\WordPressPlugin\Handler\CoreIncludeHandler;
use Psalm\WordPressPlugin\Handler\HookCallHandler;
use Psalm\WordPressPlugin\Handler\HookCollector;
use Psalm\WordPressPlugin\Handler\ListPluckHandler;
use Psalm\WordPressPlugin\Handler\ParseArgsHandler;
use Psalm\WordPressPlugin\Handler\ParseUrlHandler;
use Psalm\WordPressPlugin\Handler\ShortcodeTaintHandler;
use Psalm\WordPressPlugin\Handler\StubDocblockHandler;
use Psalm\WordPressPlugin\Handler\WpdbHandler;
use Psalm\WordPressPlugin\Handler\WpQueryHandler;
use Psalm\WordPressPlugin\Hooks\HookFile;
use Psalm\WordPressPlugin\Hooks\HookRegistry;

/** @api */
final class Plugin implements PluginEntryPointInterface
{
    /** Stub files of the packages that are loaded only when installed. */
    private const OPTIONAL_STUBS = [
        'php-stubs/wordpress-tests-stubs' => [ 'wordpress-tests-stubs.php' ],
        'php-stubs/woocommerce-stubs' => [ 'woocommerce-stubs.php', 'woocommerce-packages-stubs.php' ],
        'php-stubs/acf-pro-stubs' => [ 'acf-pro-stubs.php' ],
    ];

    #[\Override]
    public function __invoke(RegistrationInterface $registration, ?\SimpleXMLElement $config = null): void
    {
        spl_autoload_register([ self::class, 'loadClass' ], prepend: true);

        // e.g. psalm-plugin added the new class name next to the old one with options
        if ($config === null && self::hasEntryWithOptions()) {
            return;
        }

        HookRegistry::$hooks = [];
        HookRegistry::$guesses = [];

        // Psalm takes only loaded classes
        foreach ([ HookCallHandler::class, ParseUrlHandler::class, HookCollector::class ] as $handler) {
            class_exists($handler);
            $registration->registerHooksFromClass($handler);
        }

        // if all possible params of an apply_filters should be required.
        HookCallHandler::$requireAllParams = isset($config->requireAllParams) && self::getBool('requireAllParams', $config->requireAllParams['value']);

        // the stubs included in this plugin are loaded by default.
        if (! isset($config->useDefaultStubs) || self::getBool('useDefaultStubs', $config->useDefaultStubs['value'])) {
            $vendor_stubs = self::getVendorStubFiles();
            array_map(
                [ $registration, 'addStubFile' ],
                [
                    ...$vendor_stubs,
                    dirname(__DIR__) . '/stubs/globals.php',
                    dirname(__DIR__) . '/stubs/overrides.php',
                    // last: it replaces the declarations of wordpress-stubs
                    dirname(__DIR__) . '/stubs/taint.php',
                ],
            );

            StubDocblockHandler::$stubFiles = array_fill_keys($vendor_stubs, true);
            $registration->registerHooksFromClass(StubDocblockHandler::class);
            class_exists(CoreIncludeHandler::class); // registration does not autoload
            $registration->registerHooksFromClass(CoreIncludeHandler::class);
            // only what WordPress sets before it loads must-use plugins
            Config::getInstance()->globals += [
                '$table_prefix' => 'string',
                '$wp_filter' => 'array<string, WP_Hook>',
                '$wp_version' => 'string',
                '$wpdb' => 'wpdb',
            ];
            class_exists(WpdbHandler::class); // registration does not autoload
            $registration->registerHooksFromClass(WpdbHandler::class);

            // needs the escapes of the stubs; registerHooksFromClass() doesn't autoload
            class_exists(ShortcodeTaintHandler::class);
            $registration->registerHooksFromClass(ShortcodeTaintHandler::class);

            foreach ([ ListPluckHandler::class, ParseArgsHandler::class, WpQueryHandler::class ] as $handler) {
                class_exists($handler);
                $registration->registerHooksFromClass($handler);
            }
        }

        // the hooks included in this plugin are loaded by default.
        if (! isset($config->useDefaultHooks) || self::getBool('useDefaultHooks', $config->useDefaultHooks['value'])) {
            $wp_hooks_data_dir = self::getPackageDir('wp-hooks/wordpress-core') . '/hooks';

            HookFile::load($wp_hooks_data_dir . '/actions.json');
            HookFile::load($wp_hooks_data_dir . '/filters.json');
        }

        if (! empty($config->hooks)) {
            $hooks = [];

            $psalm_config = Config::getInstance();
            if ($psalm_config->resolve_from_config_file) {
                $base_dir = $psalm_config->base_dir;
            } else {
                $base_dir = getcwd();
            }

            foreach ($config->hooks as $hook_data) {
                foreach ($hook_data as $type => $data) {
                    if ($type === 'file') {
                        // this is a SimpleXmlElement, therefore we need to cast it to string!
                        $file = (string) $data['name'];
                        if ($file[0] !== '/') {
                            $file = $base_dir . '/' . $file;
                        }

                        if (! is_file($file)) {
                            throw new \BadMethodCallException(
                                sprintf('Hook file "%s" does not exist', $file),
                            );
                        }

                        // File as key, to avoid loading the same hooks multiple times.
                        $hooks[ $file ] = $file;
                    } elseif ($type === 'directory') {
                        $directory = rtrim((string) $data['name'], '/');
                        if ($directory[0] !== '/') {
                            $directory = $base_dir . '/' . $directory;
                        }

                        if (! is_dir($directory)) {
                            throw new \BadMethodCallException(
                                sprintf('Hook directory "%s" does not exist', $directory),
                            );
                        }

                        $directories = [ $directory ];
                        if (isset($data['recursive']) && self::getBool('recursive', $data['recursive'])) {
                            $sub_directories = glob($directory . '/*', GLOB_ONLYDIR);
                            if ($sub_directories !== false) {
                                $directories = array_merge($sub_directories, $directories);
                            }
                        }

                        foreach ($directories as $directory) {
                            foreach ([ 'actions', 'filters', 'hooks' ] as $file_name) {
                                $file_path = $directory . '/' . $file_name . '.json';
                                if (is_file($file_path)) {
                                    $hooks[ $file_path ] = $file_path;
                                }
                            }
                        }
                    }
                }
            }

            foreach ($hooks as $file) {
                HookFile::load($file);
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

    /**
     * Whether the config of Psalm has options for this plugin, under any of its names.
     */
    private static function hasEntryWithOptions(): bool
    {
        foreach (Config::getInstance()->getPluginClasses() as ['class' => $class, 'config' => $options]) {
            // is_a() could autoload the other name from another installation
            if ($options !== null && in_array(strtolower(ltrim($class, '\\')), [ 'psalm\wordpressplugin\plugin', 'psalmwordpress\plugin' ], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param ?\SimpleXMLElement $value the attribute with the value, null if it is missing
     */
    private static function getBool(string $option, ?\SimpleXMLElement $value): bool
    {
        return match ((string) $value) {
            'true' => true,
            'false' => false,
            default => throw new \RuntimeException(sprintf(
                'The value of "%s" in the config of the WordPress plugin must be "true" or "false", %s given',
                $option,
                $value === null ? 'no "value" attribute' : '"' . (string) $value . '"',
            )),
        };
    }

    /**
     * The directory of an installed Composer package, wherever the vendor directory is.
     */
    private static function getPackageDir(string $package): string
    {
        return self::findPackageDir($package)
            ?? throw new \RuntimeException(sprintf('The directory of the package "%s" was not found', $package));
    }

    /**
     * Like getPackageDir(), but null when the package is not installed.
     */
    private static function findPackageDir(string $package): ?string
    {
        // The autoloader of psalm.phar resolves this class to its own prefixed copy, a fatal error: load the real one.
        if (! class_exists(InstalledVersions::class, false)) {
            $class_file = Config::getInstance()->getComposerFilePathForClassLike(InstalledVersions::class);
            if (is_string($class_file)) {
                /** @psalm-suppress UnresolvableInclude the path is known only at runtime */
                require_once $class_file;
            }
        }

        $path = InstalledVersions::isInstalled($package) ? InstalledVersions::getInstallPath($package) : null;

        // Psalm installed outside of the project has its own packages: use those installed with this plugin.
        foreach (InstalledVersions::getAllRawData() as ['versions' => $packages]) {
            // Packagist has the plugin under its old name too
            $plugin_path = $packages['psalm/plugin-wordpress']['install_path'] ?? $packages['humanmade/psalm-plugin-wordpress']['install_path'] ?? null;
            if ($plugin_path !== null && realpath($plugin_path) === dirname(__DIR__)) {
                $path = $packages[$package]['install_path'] ?? null;
                break;
            }
        }

        $directory = $path === null ? false : realpath($path);

        return $directory === false ? null : $directory;
    }

    /**
     * @return list<string> paths in the form Psalm reports issues of these files with
     */
    private static function getVendorStubFiles(): array
    {
        $wp_cli = self::getPackageDir('php-stubs/wp-cli-stubs') . DIRECTORY_SEPARATOR;
        $optional = [];
        foreach (self::OPTIONAL_STUBS as $package => $files) {
            $directory = self::findPackageDir($package);
            if ($directory === null) {
                continue;
            }

            foreach ($files as $file) {
                $optional[] = $directory . DIRECTORY_SEPARATOR . $file;
            }

            if ($package === 'php-stubs/wordpress-tests-stubs') {
                $optional[] = dirname(__DIR__) . '/stubs/test-library.php';
            }
        }

        return [
            self::getPackageDir('php-stubs/wordpress-stubs') . DIRECTORY_SEPARATOR . 'wordpress-stubs.php',
            self::getPackageDir('php-stubs/wordpress-globals') . DIRECTORY_SEPARATOR . 'wordpress-globals.php',
            $wp_cli . 'wp-cli-stubs.php',
            $wp_cli . 'wp-cli-commands-stubs.php',
            $wp_cli . 'wp-cli-i18n-stubs.php',
            $wp_cli . 'wp-cli-tools-stubs.php',
            ...$optional,
        ];
    }
}
