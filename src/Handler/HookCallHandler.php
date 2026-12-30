<?php

namespace Psalm\WordPressPlugin\Handler;

use PhpParser;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use Psalm\Codebase;
use Psalm\CodeLocation;
use Psalm\Issue\PluginIssue;
use Psalm\IssueBuffer;
use Psalm\Plugin\EventHandler\AfterEveryFunctionCallAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterEveryFunctionCallAnalysisEvent;
use Psalm\Plugin\EventHandler\Event\FunctionParamsProviderEvent;
use Psalm\Plugin\EventHandler\Event\FunctionReturnTypeProviderEvent;
use Psalm\Plugin\EventHandler\FunctionParamsProviderInterface;
use Psalm\Plugin\EventHandler\FunctionReturnTypeProviderInterface;
use Psalm\StatementsSource;
use Psalm\Storage\FunctionLikeParameter;
use Psalm\Type;
use Psalm\Type\Atomic\TCallable;
use Psalm\Type\Atomic\TIntRange;
use Psalm\Type\Union;
use Psalm\WordPressPlugin\Hooks\CallArgument;
use Psalm\WordPressPlugin\Hooks\Hook;
use Psalm\WordPressPlugin\Hooks\HookCallback;
use Psalm\WordPressPlugin\Hooks\HookKind;
use Psalm\WordPressPlugin\Hooks\HookName;
use Psalm\WordPressPlugin\Hooks\HookRegistry;
use Psalm\WordPressPlugin\Hooks\UnknownClassFinder;
use Psalm\WordPressPlugin\Issue\DeprecatedHook;
use Psalm\WordPressPlugin\Issue\HookInvalidArgs;
use Psalm\WordPressPlugin\Issue\HookNotFound;

/**
 * Types and checks the calls of the hook functions, such as add_action() and apply_filters().
 *
 * @internal
 */
final class HookCallHandler implements AfterEveryFunctionCallAnalysisInterface, FunctionParamsProviderInterface, FunctionReturnTypeProviderInterface
{
    /** Whether every documented parameter of a hook is required in do_action() and apply_filters(). */
    public static bool $requireAllParams = false;

    /** Whether an unknown hook is reported even if its name is not similar to a known one. */
    public static bool $reportAllUnknownHooks = false;

    /**
     * Registers the hooks whose names only the analysis resolves, and reports deprecated ones that are still invoked.
     */
    #[\Override]
    public static function afterEveryFunctionCallAnalysis(AfterEveryFunctionCallAnalysisEvent $event): void
    {
        $function_id = $event->getFunctionId();
        $kind = match ($function_id) {
            'apply_filters', 'apply_filters_ref_array', 'apply_filters_deprecated' => HookKind::Filter,
            'do_action', 'do_action_ref_array', 'do_action_deprecated' => HookKind::Action,
            default => null,
        };
        // there are custom implementations of "deprecated_hook", e.g. for "wcs". They say nothing about the kind.
        if ($kind === null && ! str_ends_with($function_id, '_deprecated_hook')) {
            return;
        }

        $statements_source = $event->getStatementsSource();
        $name = CallArgument::find($event->getExpr()->args, 0, $kind === null ? 'hook' : 'hook_name');
        $hook_name = $name === null ? null : HookName::read($name, $event->getContext(), $statements_source, $statements_source->getNodeTypeProvider()->getType($name));
        if ($hook_name === null) {
            return;
        }

        if ($kind === null) {
            HookRegistry::register($hook_name, null, [], true);

            return;
        }

        $is_deprecated = str_ends_with($function_id, '_deprecated');
        $hook = HookRegistry::find($hook_name, $kind);
        if ($hook === null) {
            // the arguments of one invocation say nothing about the ones of the others.
            HookRegistry::register($hook_name, $kind, [], $is_deprecated, true);

            return;
        }

        if ($hook->isDeprecated && ! $is_deprecated) {
            [ $kind_name, $suggestion ] = $kind === HookKind::Filter ? [ 'filter', 'apply_filters_deprecated' ] : [ 'action', 'do_action_deprecated' ];
            self::report($statements_source, new DeprecatedHook(
                'Hook "' . $hook_name . '" is deprecated. If you still need this, check if there is a replacement for it. Otherwise, if this is a 3rd party ' . $kind_name . ', you can remove it. If it is your own/custom, please use "' . $suggestion . '" here instead and add an "@deprecated new" comment in the phpdoc',
                new CodeLocation($statements_source, $event->getExpr()),
            ));
        }
    }

    /**
     * The *_ref_array() and *_deprecated() functions are not supported yet: they keep the params of the stubs.
     *
     * @return non-empty-list<lowercase-string>
     *
     * @psalm-pure
     */
    #[\Override]
    public static function getFunctionIds(): array
    {
        return [
            'add_action',
            'add_filter',
            'do_action',
            'apply_filters',
            'did_action',
            'did_filter',
            'doing_action',
            'doing_filter',
            'has_action',
            'has_filter',
            'remove_action',
            'remove_filter',
            'remove_all_actions',
            'remove_all_filters',
        ];
    }

    /**
     * @return ?array<int, FunctionLikeParameter>
     */
    #[\Override]
    public static function getFunctionParams(FunctionParamsProviderEvent $event): ?array
    {
        $name = CallArgument::find($event->getCallArgs(), 0, 'hook_name');
        $hook_name = $name === null ? null : HookName::read($name, $event->getContext(), $event->getStatementsSource());
        if ($name === null || $hook_name === null) {
            return null;
        }

        $function_id = $event->getFunctionId();
        $kind = str_contains($function_id, 'action') ? HookKind::Action : HookKind::Filter;
        $is_invocation = in_array($function_id, [ 'do_action', 'apply_filters' ], true);
        // add_action() and the like only call their filter function: they work with a hook of either kind.
        $is_alias = ! $is_invocation && ! str_starts_with($function_id, 'did_');
        $hook = self::findHook($event, $name, $hook_name, $kind, $is_invocation, $is_alias);

        return match (true) {
            $hook === null => null,
            $is_invocation => self::getInvocationParams($hook, $event->getCallArgs()),
            in_array($function_id, [ 'add_action', 'add_filter' ], true) => self::getSubscriptionParams($hook, $hook_name, $event),
            // the stubbed params of the other functions are fine.
            default => null,
        };
    }

    #[\Override]
    public static function getFunctionReturnType(FunctionReturnTypeProviderEvent $event): ?Union
    {
        // use the stubbed type for the others.
        if ($event->getFunctionId() !== 'apply_filters') {
            return null;
        }

        $name = CallArgument::find($event->getCallArgs(), 0, 'hook_name');
        $hook_name = $name === null ? null : HookName::read($name, $event->getContext(), $event->getStatementsSource());
        $hook = $hook_name === null ? null : HookRegistry::find($hook_name, HookKind::Filter);
        if ($hook === null) {
            return null;
        }

        // an action has the same name, or only a call to "_deprecated_hook" names the hook.
        if ($hook->kind !== HookKind::Filter) {
            return Type::getNull();
        }

        // add_filter callback must return the same type as the first documented parameter (2nd arg).
        // The type comes from a docblock: a check of the value is not a plain contradiction.
        return ($hook->types[0] ?? null)?->setFromDocblock();
    }

    /**
     * Finds the hook of a call. Reports a likely typo, a deprecated hook, and one of the other kind where it matters.
     */
    private static function findHook(FunctionParamsProviderEvent $event, Expr $name, string $hook_name, HookKind $kind, bool $is_invocation, bool $is_alias): ?Hook
    {
        $statements_source = $event->getStatementsSource();
        $code_location = $event->getCodeLocation();

        $hook = HookRegistry::find($hook_name, $kind) ?? (HookRegistry::isGuess($hook_name) ? new Hook($kind) : null);
        if ($hook === null) {
            // if we declare/invoke the hook, the hook obviously exists: the stubbed params are used.
            if ($is_invocation || ! $code_location) {
                return null;
            }

            // the collector may not have read a name only the analysis resolves, so "not found" proves nothing for it.
            $collected_name = HookName::readBeforeAnalysis(
                $statements_source->getCodebase(),
                $name,
                $statements_source->getNamespace(),
                $statements_source->getFQCLN(),
            );
            $similar_name = $collected_name === null ? null : HookRegistry::findSimilar($hook_name, $kind);
            // a dynamic name of the other kind exists too, but does not say which callbacks fit.
            $other_kind = $kind === HookKind::Action ? HookKind::Filter : HookKind::Action;
            if ($similar_name !== null || ($collected_name !== null && self::$reportAllUnknownHooks && (! $is_alias || HookRegistry::find($hook_name, $other_kind) === null))) {
                $suggestion = $similar_name === null ? '' : '. Did you mean "' . $similar_name . '"?';
                self::report($statements_source, new HookNotFound('Hook "' . $hook_name . '" not found' . $suggestion, $code_location));
            }

            return null;
        }

        if ($hook->kind !== $kind && ! $is_alias) {
            if ($code_location) {
                $mismatch = $kind === HookKind::Action ? 'a filter not an action' : 'an action not a filter';
                self::report($statements_source, new HookNotFound('Hook "' . $hook_name . '" is ' . $mismatch, $code_location));
            }

            return null;
        }

        // a plugin asks has_action() or has_filter() whether somebody still uses the hook, to warn then.
        if (! $is_invocation && $hook->isDeprecated && $code_location && ! in_array($event->getFunctionId(), [ 'has_action', 'has_filter' ], true)) {
            self::report($statements_source, new DeprecatedHook('Hook "' . $hook_name . '" is deprecated', $code_location));
        }

        // only a "_deprecated_hook" call names it: nothing is known about its callbacks. A dynamic name of the other
        // kind can be another hook: the callback is not checked either.
        return $hook->kind === null || ($hook->kind !== $kind && str_contains($hook_name, '{$')) ? null : $hook;
    }

    /**
     * The params of do_action() and apply_filters().
     *
     * @param list<Arg> $call_args
     * @return ?list<FunctionLikeParameter>
     */
    private static function getInvocationParams(Hook $hook, array $call_args): ?array
    {
        if ($hook->minimumInvokeArgs === null) {
            return null;
        }

        foreach ($call_args as $call_arg) {
            // the params have no names, and an unpacked array can be any of the arguments.
            if ($call_arg->unpack || $call_arg->name !== null) {
                return null;
            }
        }

        $max_params = count($hook->types);
        // the first argument is the hook name.
        $num_args = count($call_args) - 1;
        // more arguments than known: the collector could not read the name of this call.
        if ($num_args > $max_params || ($num_args === 0 && $hook->kind === HookKind::Filter)) {
            return null;
        }

        return [
            // generic non-empty string (don't use $hook_name, as it will report false positives for dynamic hook names that contain a variable).
            new FunctionLikeParameter('hook_name', false, Type::getNonEmptyString(), null, null, null, false),
            // when not all params should be required, we set all others to optional.
            ...self::getHookParams($hook->types, self::$requireAllParams ? $max_params : $num_args),
        ];
    }

    /**
     * The params of add_action() and add_filter(), with the type of the callback.
     *
     * @return ?list<FunctionLikeParameter>
     */
    private static function getSubscriptionParams(Hook $hook, string $hook_name, FunctionParamsProviderEvent $event): ?array
    {
        $call_args = $event->getCallArgs();
        foreach ($call_args as $call_arg) {
            // an unpacked array can be any of the arguments.
            if ($call_arg->unpack) {
                return null;
            }
        }

        $statements_source = $event->getStatementsSource();
        $code_location = $event->getCodeLocation();
        $is_action = $hook->kind === HookKind::Action;
        $max_params = count($hook->types);
        $callback = CallArgument::find($call_args, 1, 'callback');
        $accepted_args = CallArgument::find($call_args, 3, 'accepted_args');
        // null: unknown, all params are optional then.
        $num_args = match (true) {
            $accepted_args === null => 1,
            $accepted_args instanceof PhpParser\Node\Scalar\Int_ => $accepted_args->value,
            default => null,
        };

        $get_type = static fn(Expr $expr): ?Union => CallArgument::getType($expr, $event->getContext(), $statements_source);
        $codebase = $statements_source->getCodebase();
        // in a trait, "__CLASS__" is the class that uses it, which may override the method.
        $storage = $callback === null ? null : HookCallback::getStorage($callback, $get_type, $statements_source, $event->getContext()?->self);
        $declared = $storage->params ?? [];
        $last = $declared === [] ? null : $declared[count($declared) - 1];
        $variadic = $last?->is_variadic ? $last : null;

        // we must slice, to get the number of params matching the number of args, so it will report an error if the number is wrong.
        $hook_types = array_slice($hook->types, 0, $num_args);
        $has_all_params = count($hook_types) === $num_args;
        if ($hook->minimumInvokeArgs === null) {
            $num_args = null;
        }

        $closure_params = $callback instanceof PhpParser\Node\FunctionLike ? $callback->getParams() : [];
        foreach ($hook_types as $i => $type) {
            // a closure param without a native type has nothing to compare: it takes the type of the hook.
            if (isset($closure_params[$i]) && $closure_params[$i]->type === null) {
                continue;
            }

            $param = $declared[$i] ?? $variadic;
            $hook_types[$i] = self::getExpectedType($type, $param?->type, $param?->signature_type, $codebase);
        }

        // accepted_args can be higher than what the hook has: PHP ignores the args that a user function does not declare.
        $is_oversized = $num_args !== null && $num_args > $max_params;
        if ($is_oversized && $storage !== null && $variadic === null) {
            $hook_types = array_slice($hook_types, 0, count($declared));
        }

        // all args that go above the minimum invoke args must be optional.
        $hook_params = self::getHookParams(self::markForClosure($hook_types, $callback), min($num_args ?? 0, $hook->minimumInvokeArgs ?? 0), $hook->passesReferences);

        // an action without args passes an empty string, but WP-Cron passes nothing.
        $passes_empty_string = $is_action && $max_params === 0 && $num_args !== null && $num_args > 0 && ! $hook->passesNothing;

        // user functions without params ignore it, but built-in ones don't.
        if ($passes_empty_string && $callback !== null && $code_location) {
            $built_in = HookCallback::getBuiltInWithoutParams($callback, $get_type);
            if ($built_in !== null) {
                self::report($statements_source, new HookInvalidArgs(
                    'Hook "' . $hook_name . '" does not accept any args, but WordPress passes an empty string to the callback and the built-in function "' . $built_in . '" throws on it. Please pass 0 as 4th argument',
                    $code_location,
                ));
            }
        }

        $min_args = 0;
        if ($is_action) {
            // WordPress discards the value. Even void is too strict: a callback without a declared return type is reported.
            $return_type = null;
        } else {
            // technically 0 is allowed for add_filter, however it doesn't make sense since any previously filtered values would not be used and this is the wrong way to use a filter.
            $min_args = 1;
            // add_filter callback must return the same type as the first documented parameter (2nd arg).
            $hook_return_type = $hook->types[0] ?? Type::getMixed();
            $return_type = self::getExpectedType($hook_return_type, $storage?->return_type, $storage?->signature_return_type, $codebase);

            // for bool we can use 0, so "__return_true" and "__return_false" can be used without error, as for bool only (!) filters the previous value doesn't matter
            // allow this for "mixed" too, since it could be bool and we don't want to force types on badly/non-documented filters
            // same for single int type, where any previously filtered in values are often irrelevant.
            if ($hook_return_type->isBool() || $hook_return_type->isMixed() || $hook_return_type->isInt()) {
                $min_args = 0;
            }
        }

        if ($num_args === null) {
            $args_type = Type::getInt();
            // null params: the number of params can't be checked, the return type of a filter still can.
            $callable_types = [ new TCallable(null, $return_type) ];
            // the params of a closure take their types from the hook. Psalm does not check the return type of a string against a union.
            if ($callback instanceof Expr\Closure || $callback instanceof Expr\ArrowFunction) {
                $other_params = $has_all_params ? [] : [ new FunctionLikeParameter('params', false, Type::getMixed(), is_variadic: true) ];
                $callable_types[] = new TCallable([ ...$hook_params, ...$other_params ], $return_type);
            }
        } else {
            // more than the hook has is fine: WordPress passes what exists.
            $args_type = new Union([ new TIntRange($min_args, null) ]);
            $callable_types = [ new TCallable($hook_params, $return_type) ];
        }

        if ($passes_empty_string) {
            // the callback has to take the empty string, or require nothing.
            $first_param = $declared[0] ?? null;
            $string_type = self::getExpectedType(Type::getString(), $first_param?->type, $first_param?->signature_type, $codebase);
            $string_callable = new TCallable(self::getHookParams([ $string_type ], 1), $return_type);
            $callable_types = match (true) {
                // a closure param with a default would become a "string", and Psalm would report the checks of its value.
                $callback instanceof PhpParser\Node\FunctionLike && isset($callback->getParams()[0]->default) => $callable_types,
                // a union loses the signature in the messages, so only use it without the one of the callback.
                $storage === null => [ ...$callable_types, $string_callable ],
                isset($declared[0]) && ! $declared[0]->is_optional && ! $declared[0]->is_variadic => [ $string_callable ],
                default => $callable_types,
            };
        } elseif ($num_args !== null && ($accepted_args === null || ($is_oversized && $storage === null))) {
            // WordPress passes 1 arg by default, which a callback without params ignores.
            $takes_no_params = match (true) {
                $hook_params === [] => true,
                $callback === null => null,
                default => HookCallback::takesNoParams($callback, $storage, $get_type),
            };

            if ($takes_no_params !== false) {
                $no_params_type = new TCallable([], $return_type);
                // a union loses the signature in the messages, so only use it if the callback is unknown.
                $callable_types = $takes_no_params ? [ $no_params_type ] : [ $no_params_type, ...$callable_types ];
            }
        }

        return [
            // the first argument of each FunctionLikeParameter must match the param name of the function to allow the use of named arguments.
            new FunctionLikeParameter('hook_name', false, Type::getNonEmptyString(), null, null, null, false),
            new FunctionLikeParameter('callback', false, new Union($callable_types), null, null, null, false),
            // $is_optional arg in FunctionLikeParameter is true by default, so we can just set type of int directly without null (since it's not nullable anyway)
            new FunctionLikeParameter('priority', false, Type::getInt()),
            new FunctionLikeParameter('accepted_args', false, $args_type),
        ];
    }

    /**
     * The type to expect from a callback. A docblock can name a class that does not exist, such as "WP_User" in a
     * namespace: Psalm reports the docblock, and the callback does not fail for it. A native type would.
     *
     * @param Union $type of the hook, whose docblock can have the same mistake
     * @param ?Union $declared the type of the callback at this position
     * @param ?Union $native the one that PHP checks there
     */
    private static function getExpectedType(Union $type, ?Union $declared, ?Union $native, Codebase $codebase): Union
    {
        $is_broken = UnknownClassFinder::find($type, $codebase)
            || ($declared !== null && UnknownClassFinder::find($declared, $codebase)
                && ($native === null || ! UnknownClassFinder::find($native, $codebase)));

        return $is_broken ? Type::getMixed() : $type;
    }

    /**
     * @param list<Union> $types
     * @return list<FunctionLikeParameter>
     */
    private static function getHookParams(array $types, int $required_count, bool $by_ref = false): array
    {
        $params = [];
        foreach ($types as $i => $type) {
            $params[] = new FunctionLikeParameter('param', $by_ref, $type, null, null, null, $i >= $required_count);
        }

        return $params;
    }

    /**
     * A closure param without a native type takes the type of the hook, which comes from a docblock. The types of the
     * other callbacks stay unmarked, as their params are checked against them.
     *
     * @param list<Union> $types
     * @return list<Union>
     */
    private static function markForClosure(array $types, ?Expr $callback): array
    {
        if ($callback instanceof Expr\Closure || $callback instanceof Expr\ArrowFunction) {
            foreach ($callback->params as $i => $param) {
                if ($param->type === null && isset($types[$i])) {
                    $types[$i] = $types[$i]->setFromDocblock();
                }
            }
        }

        return $types;
    }

    private static function report(StatementsSource $statements_source, PluginIssue $issue): void
    {
        IssueBuffer::accepts($issue, $statements_source->getSuppressedIssues());
    }
}
