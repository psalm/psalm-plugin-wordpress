<?php

namespace Psalm\WordPressPlugin\Hooks;

use Psalm\Type;
use Psalm\Type\Union;

/**
 * The hooks Psalm knows: those of the hook files and those the project declares.
 *
 * minimum_invoke_args: null if some invocation may pass anything, types are the known ones then
 *
 * @psalm-type Hook = array{hook_type: ''|'action'|'filter', types: list<Union>, deprecated: bool, minimum_invoke_args: ?int<0, max>}
 */
final class HookRegistry
{
    /**
     * @var array<string, Hook>
     */
    public static $hooks = [];

    /** @var array<string, true> names of hooks a variable probably holds, without a kind */
    public static array $guesses = [];

    /**
     * @return Hook|null
     */
    public static function findByPattern(string $hook_name, bool $is_action_not_filter = false): ?array
    {
        // fully dynamic hooks like {$tag} cannot be used here, as they would match many hooks
        // same for {$tag}_{$hello}.
        $normalized_hook_name = preg_replace('/{(?:[^{}]+|(?R))*+}/', '{$abc}', $hook_name);
        $hook_dynamic_removed = ltrim($normalized_hook_name, '_');
        if (empty($hook_dynamic_removed)) {
            return null;
        }

        // register dynamic actions - here we can use the static name from the add_action to register it
        // this ensures that add_action for those will give correct error (e.g. if the 4th argument is not 0 for ajax) and we don't need to ignore these.
        $all_hook_names = array_keys(self::$hooks);
        // dynamic hooks exist as some_{$variable}_text.
        $dynamic_hook_names = preg_grep('/{\$/', $all_hook_names);
        if ($dynamic_hook_names === false) {
            return null;
        }

        // normalize variable name length, to ensure longer variable names don't cause wrong sorting leading to incorrect replacements later on.
        $normalized_dynamic_hook_names = preg_replace('/{(?:[^{}]+|(?R))*+}/', '{$abc}', $dynamic_hook_names);

        $dynamic_hook_names = array_combine($dynamic_hook_names, $normalized_dynamic_hook_names);

        // sort descending from longest to shortest, to avoid shorter dynamic hooks accidentally matching.
        uasort($dynamic_hook_names, function (string $a, string $b) {
            return strlen($b) - strlen($a);
        });

        $hook_type = $is_action_not_filter ? 'action' : 'filter';

        // the hook name has a variable, so we first check it against hooks that use a variable too only, to see if we get a match here already.
        $dynamic_hook_name_key = array_search($normalized_hook_name, $dynamic_hook_names, true);
        if ($dynamic_hook_name_key !== false) {
            $hook = self::$hooks[ $dynamic_hook_name_key ];

            // null: action used as filter, or the other way around.
            return $hook['hook_type'] === $hook_type ? $hook : null;
        }

        $unsure_match = null;
        foreach ($dynamic_hook_names as $dynamic_hook_name => $normalized_dynamic_hook_name) {
            if (self::$hooks[ $dynamic_hook_name ]['hook_type'] !== $hook_type) {
                // don't match actions with filters here, so we will get an error later on.
                continue;
            }

            // fully dynamic hooks like {$tag} cannot be used here, as they would match all hooks
            // same for {$tag}_{$hello}.
            $dynamic_removed = ltrim(str_replace('{$abc}', '', $normalized_dynamic_hook_name), '_');
            if (empty($dynamic_removed)) {
                continue;
            }

            // need to escape it beforehand, since we insert regex into it.
            $preg_hook_name = preg_quote($normalized_dynamic_hook_name, '/');
            // dot for dynamic hook names, e.g. load-edit.php
            // may contain a variable if the hook name is dynamic too.
            if (preg_match('/^' . str_replace('\{\$abc\}', '({\$)?[\w:>.[\]\'$\/@-]+}?', $preg_hook_name) . '$/', $hook_name) === 1) {
                return self::$hooks[ $dynamic_hook_name ];
            }

            // e.g. a class name or an empty string: it can be this hook, or an unrelated one.
            if (preg_match('/^' . str_replace('\{\$abc\}', '.*', $preg_hook_name) . '$/s', $hook_name) === 1) {
                $unsure_match ??= [
                    'hook_type' => $hook_type,
                    'types' => [],
                    'deprecated' => false,
                    'minimum_invoke_args' => null,
                ];
            }
        }

        return $unsure_match;
    }

    /**
     * @param string $hook_name
     * @param array<int<0, max>, Union> $types
     * @param ''|'action'|'filter' $hook_type
     * @param bool $has_unknown_args whether there may be other arguments than $types
     * @return void
     */
    public static function register(string $hook_name, array $types, string $hook_type, bool $is_deprecated, bool $has_unknown_args = false)
    {
        // patterns like "{$group}/{$event}" or "{$__CLASS__}_init" match unrelated hooks.
        if (str_contains($hook_name, '{$__') || preg_match('/\w/', (string) preg_replace('/{(?:[^{}]+|(?R))*+}/', '', $hook_name)) !== 1) {
            $types = [];
            $is_deprecated = false;
            $has_unknown_args = true;
        }

        // calls to "_deprecated_hook" say nothing else about the hook.
        if (isset(self::$hooks[ $hook_name ]) && $hook_type === '') {
            self::$hooks[ $hook_name ]['deprecated'] = self::$hooks[ $hook_name ]['deprecated'] || $is_deprecated;

            return;
        }

        // a filter needs a value.
        $minimum_invoke_args = $has_unknown_args || ($types === [] && $hook_type === 'filter') ? null : count($types);

        // if this hook is registered already.
        if (isset(self::$hooks[ $hook_name ])) {
            $known_invoke_args = self::$hooks[ $hook_name ]['minimum_invoke_args'];
            if ($known_invoke_args === null || $minimum_invoke_args === null) {
                $minimum_invoke_args = null;
            } elseif (self::$hooks[ $hook_name ]['hook_type'] !== '') {
                $minimum_invoke_args = min($known_invoke_args, $minimum_invoke_args);
            }

            // the name can be the one of an action and of a filter: the kind belongs to the types.
            if ($types === [] && self::$hooks[ $hook_name ]['hook_type'] !== '') {
                $hook_type = self::$hooks[ $hook_name ]['hook_type'];
            }
            // if we have more types than already registered, we overwrite existing ones, but keep additional ones (array_merge would combine them which is wrong)
            // except where type is "mixed" and we have a more specific type, we keep the more specific type
            // we do not merge types together, as this would lead to a complete chaos and no PHPDocs matching up whatsoever.
            foreach ($types as $key => $param_type) {
                if (! isset(self::$hooks[ $hook_name ]['types'][ $key ])) {
                    // new type has more types than existing.
                    break;
                }

                if ($param_type->isMixed()) {
                    $types[ $key ] = self::$hooks[ $hook_name ]['types'][ $key ];
                }
            }
            $types += self::$hooks[ $hook_name ]['types'];

            // if it's deprecated anywhere, keep it deprecated.
            $is_deprecated = self::$hooks[ $hook_name ]['deprecated'] === true ? true : $is_deprecated;
        }

        // if there are keys missing, e.g. due to an invalid docblock, we need to set them to mixed.
        if ($types !== []) {
            $types += array_fill(0, max(array_keys($types)) + 1, Type::getMixed());
            ksort($types);
        }

        self::$hooks[ $hook_name ] = [
            'hook_type' => $hook_type,
            'types' => array_values($types),
            'deprecated' => $is_deprecated,
            'minimum_invoke_args' => $minimum_invoke_args,
        ];
    }
}
