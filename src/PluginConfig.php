<?php

namespace Psalm\WordPressPlugin;

use Psalm\Config;

/**
 * The options of the plugin's <pluginClass> element.
 *
 * @internal
 */
final readonly class PluginConfig
{
    /**
     * @param list<string> $hookFiles absolute paths
     */
    private function __construct(
        public bool $reportAllUnknownHooks,
        public bool $requireAllParams,
        public bool $useDefaultStubs,
        public bool $useDefaultHooks,
        public array $hookFiles,
        public ?MinimumVersion $minimumWordPressVersion,
    ) {}

    public static function fromXml(?\SimpleXMLElement $config): self
    {
        return new self(
            reportAllUnknownHooks: self::getOption($config, 'reportAllUnknownHooks', false),
            requireAllParams: self::getOption($config, 'requireAllParams', false),
            useDefaultStubs: self::getOption($config, 'useDefaultStubs', true),
            useDefaultHooks: self::getOption($config, 'useDefaultHooks', true),
            hookFiles: self::getHookFiles($config),
            minimumWordPressVersion: self::getMinimumVersion($config),
        );
    }

    /**
     * Whether the config of Psalm has options for this plugin, under any of its names.
     */
    public static function hasEntryWithOptions(): bool
    {
        foreach (Config::getInstance()->getPluginClasses() as ['class' => $class, 'config' => $options]) {
            // is_a() could autoload the other name from another installation
            if ($options !== null && in_array(strtolower(ltrim($class, '\\')), [ 'psalm\wordpressplugin\plugin', 'psalmwordpress\plugin' ], true)) {
                return true;
            }
        }

        return false;
    }

    private static function getOption(?\SimpleXMLElement $config, string $name, bool $default): bool
    {
        return isset($config->{$name}) ? self::getBool($name, $config->{$name}['value']) : $default;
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

    private static function getMinimumVersion(?\SimpleXMLElement $config): ?MinimumVersion
    {
        if (! isset($config->minimumWordPressVersion)) {
            return null;
        }

        $value = (string) $config->minimumWordPressVersion['value'];
        if (preg_match('/^(\d+\.\d)(\.\d+)?$/', $value, $match) !== 1) {
            throw new \RuntimeException(sprintf('The value of "minimumWordPressVersion" in the config of the WordPress plugin must be a version such as "6.5", "%s" given', $value));
        }

        return new MinimumVersion($match[1], basename(Config::getInstance()->source_filename ?? 'psalm.xml'));
    }

    /**
     * @return list<string>
     */
    private static function getHookFiles(?\SimpleXMLElement $config): array
    {
        $files = [];
        foreach ($config->hooks ?? [] as $hooks) {
            foreach ($hooks as $type => $element) {
                $path = self::getAbsolutePath((string) $element['name']);
                if ($type === 'file') {
                    if (! is_file($path)) {
                        throw new \BadMethodCallException(sprintf('Hook file "%s" does not exist', $path));
                    }

                    $files[] = $path;
                } elseif ($type === 'directory') {
                    $path = rtrim($path, '/');
                    if (! is_dir($path)) {
                        throw new \BadMethodCallException(sprintf('Hook directory "%s" does not exist', $path));
                    }

                    $is_recursive = isset($element['recursive']) && self::getBool('recursive', $element['recursive']);
                    array_push($files, ...self::findHookFiles($path, $is_recursive));
                }
            }
        }

        return array_values(array_unique($files));
    }

    /**
     * @return list<string>
     */
    private static function findHookFiles(string $directory, bool $is_recursive): array
    {
        $files = [];
        $sub_directories = $is_recursive ? glob($directory . '/*', GLOB_ONLYDIR) : [];
        foreach ($sub_directories === false ? [] : $sub_directories as $sub_directory) {
            // a link can lead back to a directory above it: do not search below.
            array_push($files, ...self::findHookFiles($sub_directory, ! is_link($sub_directory)));
        }

        foreach ([ 'actions', 'filters', 'hooks' ] as $name) {
            $files[] = "$directory/$name.json";
        }

        return array_values(array_filter($files, is_file(...)));
    }

    private static function getAbsolutePath(string $path): string
    {
        // an empty path is a missing "name", not the directory of the config
        if ($path === '' || str_starts_with($path, '/')) {
            return $path;
        }

        $config = Config::getInstance();

        return ($config->resolve_from_config_file ? $config->base_dir : (string) getcwd()) . '/' . $path;
    }
}
