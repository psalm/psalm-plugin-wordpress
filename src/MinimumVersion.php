<?php

namespace Psalm\WordPressPlugin;

/**
 * The oldest WordPress version that the plugin or theme supports.
 *
 * @internal
 */
final readonly class MinimumVersion
{
    /**
     * @param string $version major and minor, such as 6.5
     * @param string $source the file that says so
     */
    public function __construct(
        public string $version,
        public string $source,
    ) {}

    /**
     * Null if the directory has no plugin or theme, several ones, or no version that can be read.
     */
    public static function find(string $directory): ?self
    {
        $main_files = [];
        foreach ([ ...self::glob($directory . '/*.php'), $directory . '/style.css' ] as $file) {
            if (self::getHeader($file, '(?:Plugin|Theme) Name') !== null) {
                $main_files[] = $file;
            }
        }

        if (count($main_files) !== 1) {
            return null;
        }

        // wordpress.org reads readme.txt only if the main file has no such header
        foreach ([ ...$main_files, ...self::glob($directory . '/[Rr][Ee][Aa][Dd][Mm][Ee].txt') ] as $file) {
            $value = self::getHeader($file, 'Requires at least');
            if ($value !== null) {
                return preg_match('/\d+\.\d/', $value, $match) === 1 ? new self($match[0], basename($file)) : null;
            }
        }

        return null;
    }

    /**
     * Like get_file_data() of WordPress. Null also if the header is empty or the file cannot be read.
     */
    private static function getHeader(string $file, string $name): ?string
    {
        $text = is_file($file) && is_readable($file) ? str_replace("\r", "\n", (string) file_get_contents($file, length: 8192)) : '';

        return preg_match('~^(?:[ \t]*<\?php)?[ \t/*#@]*' . $name . ':[ \t/*]*([^\s/*].*)$~mi', $text, $match) === 1 ? $match[1] : null;
    }

    /**
     * @return list<string>
     */
    public static function glob(string $pattern): array
    {
        $files = glob($pattern);

        return $files === false ? [] : $files;
    }
}
