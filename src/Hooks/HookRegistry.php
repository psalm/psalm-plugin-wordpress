<?php

namespace Psalm\WordPressPlugin\Hooks;

use Psalm\Type;
use Psalm\Type\Union;

/**
 * The hooks Psalm knows: those of the hook files and those the project declares.
 *
 * @internal
 */
final class HookRegistry
{
    /** Stands for every variable part of a name, as `{$id}` and `{$post->ID}` are the same for a lookup. */
    private const VARIABLE = '{$abc}';

    /** @var array<string, Hook> by name or pattern */
    private static array $hooks = [];

    /** @var array<string, Hook> those with the name of a hook of the other kind that is in $hooks */
    private static array $secondHooks = [];

    /** @var array<string, true> */
    private static array $guesses = [];

    /** @var array<string, non-empty-string> the regular expressions of the guesses that are patterns */
    private static array $guessedPatterns = [];

    /** @var array<string, true> the names in calls to "_deprecated_hook", which can come before the declarations */
    private static array $deprecatedNames = [];

    /** @var array<string, true> by name, with VARIABLE for each variable part */
    private static array $deprecatedByProject = [];

    /**
     * Some declaration of the hook says nothing about a deprecation, by the name of a kind and the name with VARIABLE
     *
     * @var array<string, array<string, true>>
     */
    private static array $untagged = [];

    /** @var array<string, true> by name with VARIABLE: a notice function or a hook file says so, which nothing takes back */
    private static array $explicitlyDeprecated = [];

    /**
     * The patterns among the names of the hooks, by their spelling with VARIABLE: `names` has all spellings, `regexps` the
     * one of a sure and the one of a possible match. Null if a pattern was added since the last lookup.
     *
     * @var ?array{names: array<string, list<string>>, regexps: array<string, array{non-empty-string, non-empty-string}>}
     */
    private static ?array $patterns = null;

    /** @var array<string, list<array{string, string}>> the names that indexNames() has seen, each with its word from getKeys() */
    private static array $index = [];

    public static function reset(): void
    {
        self::$hooks = [];
        self::$secondHooks = [];
        self::$guesses = [];
        self::$guessedPatterns = [];
        self::$deprecatedNames = [];
        self::$deprecatedByProject = [];
        self::$untagged = [];
        self::$explicitlyDeprecated = [];
        self::$patterns = null;
        self::$index = [];
    }

    /**
     * @return ?Hook of the other kind if only that one has this name
     */
    public static function find(string $hook_name, HookKind $kind): ?Hook
    {
        $hook = self::findExact($hook_name, $kind);
        // "panel_{$slot}" can be the action, and "panel_{$area}" the filter.
        $is_other_spelling = $hook?->kind !== null && $hook->kind !== $kind && str_contains($hook_name, '{$');

        return $hook === null || $is_other_spelling ? self::findPattern($hook_name, $kind) ?? $hook : $hook;
    }

    private static function findExact(string $hook_name, HookKind $kind): ?Hook
    {
        $hook = self::$hooks[$hook_name] ?? null;

        return $hook === null || $hook->kind === $kind ? $hook : self::$secondHooks[$hook_name] ?? $hook;
    }

    /**
     * Whether this can be the name in a call that cannot be read before the analysis. The kind is unknown.
     */
    public static function isGuess(string $hook_name): bool
    {
        if (isset(self::$guesses[$hook_name])) {
            return true;
        }

        foreach (self::$guessedPatterns as $possible_match) {
            if (preg_match($possible_match, $hook_name) === 1) {
                return true;
            }
        }

        return false;
    }

    public static function addGuess(string $hook_name): void
    {
        // an empty name, or one without a literal part, which would match every name.
        if (trim(HookName::replaceVariables($hook_name, ''), '_') === '') {
            return;
        }
        if (str_contains($hook_name, '{$')) {
            self::$guessedPatterns[$hook_name] = self::getRegexp(HookName::replaceVariables($hook_name, self::VARIABLE), '.*');
        } else {
            self::$guesses[$hook_name] = true;
        }
    }

    /**
     * Whether the project or WordPress has a hook of this kind with exactly this name.
     */
    public static function wasCollectedAs(string $hook_name, HookKind $kind): bool
    {
        return self::findExact($hook_name, $kind)?->kind === $kind;
    }

    /**
     * Whether the hook can be of this kind, even if find() knows it only as one of the other kind.
     */
    public static function hasKind(string $hook_name, HookKind $kind): bool
    {
        if (self::wasCollectedAs($hook_name, $kind) || self::isGuess($hook_name)) {
            return true;
        }

        self::$patterns ??= self::getPatterns();
        foreach (self::$patterns['regexps'] as $pattern => [, $possible_match]) {
            if (preg_match($possible_match, $hook_name) === 1 && self::findCommon(self::$patterns['names'][$pattern], $kind) !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the project itself calls the hook deprecated, with a notice or an "@deprecated" tag.
     */
    public static function isDeprecatedByProject(string $hook_name): bool
    {
        return isset(self::$deprecatedByProject[HookName::replaceVariables($hook_name, self::VARIABLE)]);
    }

    public static function addDeprecatedByProject(string $hook_name): void
    {
        self::$deprecatedByProject[HookName::replaceVariables($hook_name, self::VARIABLE)] = true;
    }

    /**
     * A project can deprecate one of several places that fire a hook. Only after the last declaration is it known that
     * another one has no tag.
     */
    public static function ignorePartialTags(): void
    {
        foreach (self::$hooks as $hook_name => $hook) {
            if (self::isPartlyTagged($hook_name, $hook)) {
                self::$hooks[$hook_name] = self::withDeprecation($hook, false);
            }
        }

        foreach (self::$secondHooks as $hook_name => $hook) {
            if (self::isPartlyTagged($hook_name, $hook)) {
                self::$secondHooks[$hook_name] = self::withDeprecation($hook, false);
            }
        }
    }

    /**
     * Makes the hooks known by now the ones that findSimilar() suggests.
     */
    public static function indexNames(): void
    {
        self::$index = [];
        foreach ([ self::$hooks, self::$secondHooks ] as $hooks) {
            foreach ($hooks as $hook_name => $hook) {
                if ($hook->kind === null || $hook->isDeprecated) {
                    continue;
                }

                foreach (self::getKeys($hook_name, $hook->kind) as $key => $word) {
                    self::$index[$key][] = [ $hook_name, $word ];
                }
            }
        }
    }

    /**
     * Finds `save_post` by `save_pots`, and `admin_menu` by `admin-menu`.
     */
    public static function findSimilar(string $hook_name, HookKind $kind): ?string
    {
        // delete-post-meta is as far from delete_postmeta as from delete_post_meta.
        $usual_spelling = strtr(strtolower($hook_name), '-', '_');
        $distances = [];
        foreach (self::getKeys($hook_name, $kind) as $key => $word) {
            foreach (self::$index[$key] ?? [] as [ $known_name, $known_word ]) {
                if ($word === $known_word || self::isTypo($word, $known_word)) {
                    $distances[$known_name] = levenshtein($usual_spelling, $known_name);
                }
            }
        }

        asort($distances);

        return array_key_first($distances);
    }

    /**
     * Adds a declaration of a hook to what is known about it already.
     *
     * @param ?HookKind $kind null if the declaration says only that the hook is deprecated
     * @param array<int<0, max>, Union> $types
     * @param bool $has_unknown_args whether there may be other arguments than $types
     * @param bool $passes_references whether a callback can take some argument by reference
     * @param bool $has_deprecated_tag whether the docblock of the declaration has "@deprecated"
     */
    public static function register(string $hook_name, ?HookKind $kind, array $types, bool $is_deprecated, bool $has_unknown_args = false, bool $passes_references = false, bool $has_deprecated_tag = false): void
    {
        // patterns like "{$group}/{$event}" or "{$__CLASS__}_init" match unrelated hooks, and the action of the core for
        // a change of the post status matches "woocommerce_add_to_cart".
        $is_transition = $kind === HookKind::Action && $hook_name === '{$old_status}_to_{$new_status}';
        if ($is_transition || str_contains($hook_name, '{$__') || preg_match('/\w/', HookName::replaceVariables($hook_name, '')) !== 1) {
            $types = [];
            $is_deprecated = false;
            $has_unknown_args = true;
            $has_deprecated_tag = false;
        }

        $name = HookName::replaceVariables($hook_name, self::VARIABLE);
        if ($is_deprecated) {
            self::$explicitlyDeprecated[$name] = true;
        } elseif ($kind !== null && ! $has_deprecated_tag) {
            self::$untagged[$kind->name][$name] = true;
        }

        $is_deprecated = $is_deprecated || $has_deprecated_tag;

        if ($kind !== null) {
            $is_deprecated = $is_deprecated || isset(self::$deprecatedNames[$hook_name]);
        } elseif ($is_deprecated) {
            self::$deprecatedNames[$hook_name] = true;
        }

        $known = self::$hooks[$hook_name] ?? null;
        if ($known === null && str_contains($hook_name, '{$')) {
            self::$patterns = null;
        }

        // calls to "_deprecated_hook" say nothing else about the hook.
        if ($known !== null && $kind === null) {
            self::$hooks[$hook_name] = self::withDeprecation($known, $is_deprecated);
            if (isset(self::$secondHooks[$hook_name])) {
                self::$secondHooks[$hook_name] = self::withDeprecation(self::$secondHooks[$hook_name], $is_deprecated);
            }

            return;
        }

        // an action and a filter of the same name have their own arguments.
        $is_second = $known?->kind !== null && $known->kind !== $kind;
        if ($is_second) {
            $known = self::$secondHooks[$hook_name] ?? null;
        }

        // a filter needs a value.
        $minimum_invoke_args = $has_unknown_args || ($types === [] && $kind === HookKind::Filter) ? null : count($types);

        if ($known !== null) {
            if ($known->minimumInvokeArgs === null || $minimum_invoke_args === null) {
                $minimum_invoke_args = null;
            } elseif ($known->kind !== null) {
                $minimum_invoke_args = min($known->minimumInvokeArgs, $minimum_invoke_args);
            }

            // if we have more types than already registered, we overwrite existing ones, but keep additional ones (array_merge would combine them which is wrong)
            // except where type is "mixed" and we have a more specific type, we keep the more specific type
            // we do not merge types together, as this would lead to a complete chaos and no PHPDocs matching up whatsoever.
            foreach ($types as $key => $param_type) {
                if (! isset($known->types[$key])) {
                    // new type has more types than existing.
                    break;
                }

                if ($param_type->isMixed()) {
                    $types[$key] = $known->types[$key];
                }
            }
            $types += $known->types;

            // if it's deprecated anywhere, keep it deprecated.
            $is_deprecated = $known->isDeprecated || $is_deprecated;
            $passes_references = $known->passesReferences || $passes_references;
        }

        // if there are keys missing, e.g. due to an invalid docblock, we need to set them to mixed.
        if ($types !== []) {
            $types += array_fill(0, max(array_keys($types)) + 1, Type::getMixed());
            ksort($types);
        }

        $hook = new Hook($kind, array_values($types), $is_deprecated, $minimum_invoke_args, $passes_references);
        if ($is_second) {
            self::$secondHooks[$hook_name] = $hook;
        } else {
            self::$hooks[$hook_name] = $hook;
        }
    }

    /**
     * Whether only tags say that the hook is deprecated, and not all of its declarations have one.
     */
    private static function isPartlyTagged(string $hook_name, Hook $hook): bool
    {
        if (! $hook->isDeprecated || $hook->kind === null) {
            return false;
        }

        $name = HookName::replaceVariables($hook_name, self::VARIABLE);

        return isset(self::$untagged[$hook->kind->name][$name]) && ! isset(self::$explicitlyDeprecated[$name]);
    }

    private static function withDeprecation(Hook $hook, bool $is_deprecated): Hook
    {
        return new Hook($hook->kind, $hook->types, $is_deprecated, $hook->minimumInvokeArgs, $hook->passesReferences);
    }

    /**
     * Similar names share a key: all words joined, or the words with one of them left out.
     *
     * @return array<string, string> the word that is left out by key
     */
    private static function getKeys(string $hook_name, HookKind $kind): array
    {
        // the words of a pattern or of a name in another alphabet are unknown.
        $words = preg_match('/{\$|[^\x00-\x7f]/', $hook_name) === 1 ? [] : preg_split('/[^a-z0-9]+/', strtolower($hook_name), -1, PREG_SPLIT_NO_EMPTY);
        if ($words === [] || $words === false) {
            return [];
        }

        $keys = [ $kind->name . ' ' . implode('', $words) => '' ];
        foreach ($words as $i => $word) {
            // a shorter word is often a prefix next to another one (bp, wp), and step1 is no typo of step2.
            if (preg_match('/^[a-z]{4,}$/', $word) === 1) {
                $keys[$kind->name . ' ' . implode(' ', array_replace($words, [ $i => '*' ]))] = $word;
            }
        }

        return $keys;
    }

    /**
     * Whether one letter is wrong, missing or extra, or two neighbours are swapped.
     */
    private static function isTypo(string $word, string $known_word): bool
    {
        $position = strspn($word ^ $known_word, "\0");

        return levenshtein($word, $known_word) === 1
            || substr_replace($word, strrev(substr($word, $position, 2)), $position, 2) === $known_word;
    }

    /**
     * Finds `save_post_{$post_type}` by the name `save_post_page` or by the pattern `save_post_{$type}`.
     */
    private static function findPattern(string $hook_name, HookKind $kind): ?Hook
    {
        self::$patterns ??= self::getPatterns();

        // the hook name has a variable, so we first check it against hooks that use a variable too only, to see if we get a match here already.
        $spellings = self::$patterns['names'][HookName::replaceVariables($hook_name, self::VARIABLE)] ?? [];
        if ($spellings !== []) {
            // "rest_insert_{$taxonomy}" means "rest_insert_{$this->taxonomy}" rather than "rest_insert_{$this->post_type}".
            $shorten = static fn(string $name): string => (string) preg_replace('/\$(\w+->)+/', '$', $name);
            $likely = array_filter($spellings, static fn(string $spelling): bool => $shorten($spelling) === $shorten($hook_name));

            return self::findCommon($spellings, $kind, self::findCommon($likely, $kind));
        }

        $hook = null;
        $is_possible = false;
        $sure_spellings = [];
        $specificity = null;
        foreach (self::$patterns['regexps'] as $pattern => [ $sure_match, $possible_match ]) {
            // the most specific pattern of this kind is meant, or another one that is equally specific.
            if ($hook !== null && self::getSpecificity($pattern) !== $specificity) {
                break;
            }
            if (preg_match($possible_match, $hook_name) !== 1) {
                continue;
            }

            $spellings = self::$patterns['names'][$pattern];
            if (preg_match($sure_match, $hook_name) === 1) {
                // the other kind counts too: add_filter( 'manage_book_posts_custom_column' ) is meant for a longer action.
                array_push($sure_spellings, ...$spellings);
                $hook = self::findCommon($sure_spellings, $kind);
                $specificity = self::getSpecificity($pattern);
            } else {
                $is_possible = $is_possible || self::findCommon($spellings, $kind) !== null;
            }
        }

        // e.g. a class name or an empty string: it can be this hook, or an unrelated one.
        return $hook ?? ($is_possible ? new Hook($kind) : null);
    }

    /**
     * What is known about a name that fits all these spellings. If they differ, each of them can be meant: the types are
     * only for closures then, those of the likely hook or the ones on which all that pass the argument agree.
     *
     * @param array<string> $spellings
     * @return ?Hook null if none of them is of this kind
     */
    private static function findCommon(array $spellings, HookKind $kind, ?Hook $likely = null): ?Hook
    {
        $has_kind = false;
        $hooks = [];
        foreach ($spellings as $spelling) {
            foreach ([ self::$hooks[$spelling], self::$secondHooks[$spelling] ?? null ] as $hook) {
                // null: only a "_deprecated_hook" call names it.
                if ($hook?->kind !== null) {
                    $has_kind = $has_kind || $hook->kind === $kind;
                    $hooks[implode(' ', [ $hook->kind->name, $hook->isDeprecated, $hook->minimumInvokeArgs ?? 'any', $hook->passesReferences, ...$hook->types ])] = $hook;
                }
            }
        }

        if (! $has_kind) {
            return null;
        }
        if (count($hooks) === 1) {
            return reset($hooks);
        }

        $types = [];
        foreach ($likely === null ? $hooks : [ $likely ] as $hook) {
            // e.g. {$old_status}_to_{$new_status}: the types of the others can be wrong for it.
            if ($hook->types === [] && $hook->minimumInvokeArgs === null) {
                return new Hook($kind, isAmbiguous: true);
            }

            $types += $hook->types;
            foreach ($hook->types as $i => $type) {
                if ((string) $types[$i] !== (string) $type) {
                    $types[$i] = Type::getMixed();
                }
            }
        }

        return new Hook($kind, array_values($types), isAmbiguous: true);
    }

    /**
     * @return array{names: array<string, list<string>>, regexps: array<string, array{non-empty-string, non-empty-string}>}
     */
    private static function getPatterns(): array
    {
        $patterns = [];
        foreach (self::$hooks as $hook_name => $_) {
            if (str_contains($hook_name, '{$')) {
                $patterns[$hook_name] = HookName::replaceVariables($hook_name, self::VARIABLE);
            }
        }

        // sort descending from longest to shortest, to avoid shorter dynamic hooks accidentally matching.
        uasort($patterns, static fn(string $a, string $b): int => self::getSpecificity($b) <=> self::getSpecificity($a));

        $names = $regexps = [];
        foreach ($patterns as $hook_name => $pattern) {
            $names[$pattern][] = $hook_name;

            // fully dynamic hooks like {$tag} cannot be used here, as they would match all hooks
            // same for {$tag}_{$hello}.
            if (empty(ltrim(str_replace(self::VARIABLE, '', $pattern), '_'))) {
                continue;
            }

            $regexps[$pattern] = [
                // dot for dynamic hook names, e.g. load-edit.php
                // may contain a variable if the hook name is dynamic too.
                self::getRegexp($pattern, '({\$)?[\w:>.[\]\'$\/@-]+}?'),
                self::getRegexp($pattern, '.*'),
            ];
        }

        return [ 'names' => $names, 'regexps' => $regexps ];
    }

    /**
     * @return array{int, int} the length, then fewer variables: pre_option_{$option} comes before pre_{$taxonomy}_{$field}
     */
    private static function getSpecificity(string $pattern): array
    {
        return [ strlen($pattern), -substr_count($pattern, self::VARIABLE) ];
    }

    /**
     * @param string $pattern a name with VARIABLE for each variable part
     * @param string $variable the regular expression for VARIABLE
     * @return non-empty-string
     */
    private static function getRegexp(string $pattern, string $variable): string
    {
        $literal_parts = array_map(static fn(string $part): string => preg_quote($part, '/'), explode(self::VARIABLE, $pattern));

        return '/^' . implode($variable, $literal_parts) . '$/s';
    }
}
