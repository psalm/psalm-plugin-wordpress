<?php

namespace Psalm\WordPressPlugin\Hooks;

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
    /** To dismiss a notice changes nothing that matters, and the hooks for visitors are public on purpose. */
    private const SKIPPED = '/dismiss|notice|^(wp_ajax|admin_post)_nopriv(_|$)/i';

    /** @var array<string, array<string, true>> the ids of the callbacks by hook, '' stands for an unknown one */
    private static array $callbacks = [];

    /** @var array<string, array<string, true>> the hooks by the id of the callback */
    private static array $hooks = [];

    public static function reset(): void
    {
        self::$callbacks = self::$hooks = [];
    }

    public static function add(string $hook_name, ?string $callback_id): void
    {
        // a name with a variable part is not known
        if (str_contains($hook_name, '{$')) {
            return;
        }

        self::$callbacks[$hook_name][$callback_id ?? ''] = true;
        if ($callback_id !== null) {
            self::$hooks[$callback_id][$hook_name] = true;
        }
    }

    /**
     * The hook for which this callback has to check a nonce.
     */
    public static function findHook(string $callback_id): ?string
    {
        foreach (self::$hooks[$callback_id] ?? [] as $hook_name => $_) {
            // another callback of the hook can have the check
            if (count(self::$callbacks[$hook_name]) === 1
                && preg_match(self::SKIPPED, $hook_name) !== 1
                && ! isset(self::$callbacks[(string) preg_replace('/^(wp_ajax|admin_post)_/', '$1_nopriv_', $hook_name)])
            ) {
                return $hook_name;
            }
        }

        return null;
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
            if (count($callback->items) !== 2) {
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
        if ($method === null || ! $codebase->classlike_storage_provider->has($class)) {
            return null;
        }

        $method_id = $codebase->classlike_storage_provider->get($class)->declaring_method_ids[strtolower($method)] ?? null;

        return $method_id === null ? null : strtolower((string) $method_id);
    }
}
