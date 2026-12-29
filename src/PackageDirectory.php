<?php

namespace Psalm\WordPressPlugin;

use Composer\InstalledVersions;
use Psalm\Config;

/**
 * The directory of an installed Composer package, wherever the vendor directory is.
 *
 * @internal
 */
final class PackageDirectory
{
    public static function get(string $package): string
    {
        return self::find($package)
            ?? throw new \RuntimeException(sprintf('The directory of the package "%s" was not found', $package));
    }

    /**
     * The directory of this plugin. Psalm loads the file of Plugin from the project, but this class can come from another
     * installation, if Psalm is installed outside of the project.
     */
    public static function ofPlugin(): string
    {
        return dirname((string) (new \ReflectionClass(Plugin::class))->getFileName(), 2);
    }

    /**
     * Like get(), but null when the package is not installed.
     */
    public static function find(string $package): ?string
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
            if ($plugin_path !== null && realpath($plugin_path) === self::ofPlugin()) {
                $path = $packages[$package]['install_path'] ?? null;
                break;
            }
        }

        $directory = $path === null ? false : realpath($path);

        return $directory === false ? null : $directory;
    }
}
