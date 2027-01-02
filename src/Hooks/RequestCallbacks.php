<?php

namespace Psalm\WordPressPlugin\Hooks;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\MagicConst;
use Psalm\Codebase;

/**
 * The callbacks of `wp_ajax_*` and `admin_post_*`, collected before the analysis.
 *
 * The id of a callback is `function` or `class::method` in lower case, with the class that declares the method, or
 * `file:position` for a closure.
 *
 * @internal
 */
final class RequestCallbacks
{
    /**
     * To dismiss a notice changes nothing that matters, and the hooks for visitors are public on purpose. WordPress fires
     * the last ones itself, also if the project doesn't load the list of its hooks. A name with * is not known.
     */
    private const SKIPPED = '/\*|dismiss|notice|^(wp_ajax|admin_post)_nopriv(_|$)'
        . '|^(wp_ajax_(crop_image_pre_save|cropped_attachment_(id|metadata)|menu_quick_search_args)|admin_post_thumbnail_(html|size))$/i';

    /** @var array<string, string> the id of the only callback of a hook, '?' if it is unknown or there are several */
    private static array $callbacks = [];

    public static function reset(): void
    {
        self::$callbacks = [];
    }

    public static function add(string $hook_name, ?string $callback_id): void
    {
        $callback_id ??= '?';
        self::$callbacks[$hook_name] = (self::$callbacks[$hook_name] ?? $callback_id) === $callback_id ? $callback_id : '?';
    }

    /**
     * @return list<string> the hooks for which this callback has to check a nonce, sorted by name
     */
    public static function findHooks(string $callback_id): array
    {
        $hook_names = [];
        foreach (array_keys(self::$callbacks, $callback_id, true) as $hook_name) {
            $public_name = (string) preg_replace('/^(wp_ajax|admin_post)_/', '$1_nopriv_', $hook_name);
            // a hook with another callback is not among them, as that one can have the check
            $others = array_filter(array_keys(self::$callbacks), static fn(string $other): bool => $other !== $hook_name
                && preg_grep('/^' . str_replace('\*', '.*', preg_quote($other, '/')) . '$/s', [ $hook_name, $public_name ]) !== []);
            if ($others === [] && preg_match(self::SKIPPED, $hook_name) !== 1) {
                $hook_names[] = $hook_name;
            }
        }

        sort($hook_names);

        return $hook_names;
    }

    /**
     * @param ?string $class the class with the expression
     */
    public static function findId(Codebase $codebase, Expr $callback, string $file_path, ?string $namespace, ?string $class): ?string
    {
        if ($callback instanceof Closure || $callback instanceof ArrowFunction) {
            return $file_path . ':' . $callback->getStartFilePos();
        }

        if ($callback instanceof CallLike) {
            return $callback->isFirstClassCallable() ? self::findCalleeId($codebase, $callback, $class) : null;
        }

        $read = static fn(Expr $name): ?string => HookName::readBeforeAnalysis($codebase, $name, $namespace, $class);
        if ($callback instanceof Array_) {
            // [ 1 => 'save', 0 => $this ] is a callback too
            $has_keys = array_filter($callback->items, static fn(ArrayItem $item): bool => $item->key !== null || $item->unpack) !== [];
            if ($has_keys || count($callback->items) !== 2) {
                return null;
            }

            [ $object, $method ] = [ $callback->items[0]->value, $callback->items[1]->value ];
            $is_this = ($object instanceof Variable && $object->name === 'this') || $object instanceof MagicConst\Class_;

            return self::findMethodId($codebase, $is_this ? $class : $read($object), $read($method));
        }

        $name = $read($callback);
        if ($name === null) {
            return null;
        }

        $parts = explode('::', $name, 2);

        return isset($parts[1]) ? self::findMethodId($codebase, $parts[0], $parts[1]) : strtolower(ltrim($name, '\\'));
    }

    /**
     * The function that a call by name runs: the one of the namespace if the project declares it, or else the global one.
     */
    public static function getFunctionName(Codebase $codebase, Name $name): string
    {
        /** @var ?string $resolved_name null for a name without a namespace in a namespace */
        $resolved_name = $name->getAttribute('resolvedName');
        if ($resolved_name === null) {
            /** @var string $namespaced_name */
            $namespaced_name = $name->getAttribute('namespacedName');
            $resolved_name = $codebase->functions->isDeclaredInCode($namespaced_name, $codebase->scanner) ? $namespaced_name : $name->toString();
        }

        return strtolower($resolved_name);
    }

    private static function findCalleeId(Codebase $codebase, CallLike $call, ?string $class): ?string
    {
        if ($call instanceof FuncCall) {
            return $call->name instanceof Name ? self::getFunctionName($codebase, $call->name) : null;
        }

        if ($call instanceof MethodCall && $call->var instanceof Variable && $call->var->name === 'this' && $call->name instanceof Identifier) {
            return self::findMethodId($codebase, $class, $call->name->name);
        }

        if ($call instanceof StaticCall && $call->class instanceof Name && $call->name instanceof Identifier) {
            /** @var ?string $resolved_name null for self, static and parent */
            $resolved_name = $call->class->getAttribute('resolvedName');

            return self::findMethodId($codebase, $call->class->toLowerString() === 'self' ? $class : $resolved_name, $call->name->name);
        }

        return null;
    }

    private static function findMethodId(Codebase $codebase, ?string $class, ?string $method): ?string
    {
        $class = ltrim($class ?? '', '\\');
        $classes = $codebase->classlike_storage_provider;
        // the class that uses a trait can have its own method, also with an alias for the one of the trait
        if ($method === null || ! $classes->has($class) || $classes->get($class)->is_trait) {
            return null;
        }

        $method_id = $classes->get($class)->declaring_method_ids[strtolower($method)] ?? null;

        return $method_id === null ? null : strtolower((string) $method_id);
    }
}
