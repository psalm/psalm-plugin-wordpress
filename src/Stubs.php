<?php

namespace Psalm\WordPressPlugin;

use Psalm\Config;

/**
 * The stubs that the plugin loads.
 *
 * @internal
 */
final class Stubs
{
    /** Only what WordPress sets before it loads must-use plugins. */
    public const GLOBALS = [
        '$table_prefix' => 'string',
        '$wp_filter' => 'array<string, WP_Hook>',
        '$wp_version' => 'string',
        '$wpdb' => 'wpdb',
    ];

    private const REQUIRED = [
        'php-stubs/wordpress-stubs' => [ 'wordpress-stubs.php' ],
        'php-stubs/wordpress-globals' => [ 'wordpress-globals.php' ],
        'php-stubs/wp-cli-stubs' => [ 'wp-cli-stubs.php', 'wp-cli-commands-stubs.php', 'wp-cli-i18n-stubs.php', 'wp-cli-tools-stubs.php' ],
    ];

    private const TEST_LIBRARY = 'php-stubs/wordpress-tests-stubs';

    /** Loaded only when the project has the package. */
    private const OPTIONAL = [
        self::TEST_LIBRARY => [ 'wordpress-tests-stubs.php' ],
        'php-stubs/woocommerce-stubs' => [ 'woocommerce-stubs.php', 'woocommerce-packages-stubs.php' ],
        'php-stubs/acf-pro-stubs' => [ 'acf-pro-stubs.php' ],
    ];

    public static function getWordPressFile(): string
    {
        return PackageDirectory::get('php-stubs/wordpress-stubs') . DIRECTORY_SEPARATOR . 'wordpress-stubs.php';
    }

    /**
     * The files of other packages.
     *
     * @return list<string> paths in the form Psalm reports issues of these files with
     */
    public static function getVendorFiles(): array
    {
        $paths = [];
        foreach (self::REQUIRED + self::OPTIONAL as $package => $files) {
            $directory = isset(self::REQUIRED[$package]) ? PackageDirectory::get($package) : PackageDirectory::find($package);
            foreach ($directory === null ? [] : $files as $file) {
                $paths[] = $directory . DIRECTORY_SEPARATOR . $file;
            }
        }

        return $paths;
    }

    /**
     * The files of this plugin, which correct the ones of other packages: Psalm has to load them later.
     *
     * @return list<string>
     */
    public static function getOwnFiles(): array
    {
        $directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'stubs' . DIRECTORY_SEPARATOR;

        return [
            ...(PackageDirectory::find(self::TEST_LIBRARY) === null ? [] : [ $directory . 'test-library.php' ]),
            $directory . 'constants.php',
            $directory . 'wp-cli.php',
            $directory . 'wpdb.php',
            $directory . 'overrides.php',
            // Without the option Psalm forgets narrowed properties after a call that may write them, which a callback of
            // a filter may do. The annotations of this file say that the call writes none.
            ...(Config::getInstance()->remember_property_assignments_after_call ? [ $directory . 'helpers.php' ] : []),
            $directory . 'taint.php',
        ];
    }
}
