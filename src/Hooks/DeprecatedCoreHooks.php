<?php

namespace Psalm\WordPressPlugin\Hooks;

use Psalm\Type;

/**
 * The hooks that WordPress deprecated, which wp-hooks/wordpress-core leaves out.
 *
 * @internal
 */
final class DeprecatedCoreHooks
{
    /** @var array<string, array{string, string}> the version of the deprecation and the replacement ('' if none), by hook name */
    private static array $deprecations = [];

    public static function load(): void
    {
        /** @var array<string, array{'action'|'filter', list<string>, string, string, string}> $hooks */
        $hooks = require __DIR__ . '/deprecated-core-hooks.php';
        foreach ($hooks as $hook_name => [ $kind, $types, $version, $replacement ]) {
            // deprecated also without a replacement: a typo must not suggest the hook.
            HookRegistry::register($hook_name, $kind === 'action' ? HookKind::Action : HookKind::Filter, array_map(Type::parseString(...), $types), true);
            self::$deprecations[$hook_name] = [ $version, $replacement ];
        }
    }

    public static function reset(): void
    {
        self::$deprecations = [];
    }

    /**
     * @return array<string, string> the version that added each hook, such as "5.5"
     */
    public static function getVersions(): array
    {
        /** @var array<string, array{4: string, ...}> $hooks */
        $hooks = require __DIR__ . '/deprecated-core-hooks.php';

        return array_map(static fn(array $hook): string => $hook[4], $hooks);
    }

    /**
     * @return ?string '' if WordPress names none, null if it is not a hook that WordPress deprecated
     */
    public static function getReplacement(string $hook_name): ?string
    {
        return self::$deprecations[$hook_name][1] ?? null;
    }

    /**
     * Whether the code also knows the replacement or checks the version: it uses the old hook for older versions then,
     * or next to the new one. Without a replacement, nothing tells an outdated use from one on purpose.
     */
    public static function isUsedOnPurpose(string $hook_name, string $code): bool
    {
        if (! isset(self::$deprecations[$hook_name])) {
            return false;
        }

        [ $version, $replacement ] = self::$deprecations[$hook_name];
        if ($replacement === '') {
            return true;
        }

        $names = [];
        foreach (preg_split('/, | or /', $replacement) ?: [] as $name) {
            $names[] = preg_match('/(\w+)\(\)$/', $name, $function) === 1
                ? $function[1] . '\s*\('
                // e.g. "category_edit_form_fields" or "$taxonomy . '_edit_form_fields'"
                : HookName::replaceVariables($name, '\w*') . '[\'"]';
        }

        // WordPress added "wp_insert_site" in the same version, and plugins such as Solr Power use it instead. It is no
        // replacement to name: it fires before the tables of the site exist.
        if ($hook_name === 'wpmu_new_blog') {
            $names[] = 'wp_insert_site[\'"]';
        }

        // "5.8" is the same version as "5.8.0".
        $version = str_ends_with($version, '.0') ? preg_quote(substr($version, 0, -2), '/') . '(?:\.0)?' : preg_quote($version, '/');

        // a comment that names the replacement, such as a to-do, does not use it
        $code = implode('', array_filter(\PhpToken::tokenize($code), static fn(\PhpToken $token): bool => ! $token->is([ T_COMMENT, T_DOC_COMMENT ])));

        // with a suffix such as "5.8-alpha-1" too
        return preg_match('/\b(?:' . implode('|', $names) . ')|[\'"]' . $version . '(?:-\w+)*[\'"]/', $code) === 1;
    }
}
