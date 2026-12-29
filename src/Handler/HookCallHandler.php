<?php

namespace Psalm\WordPressPlugin\Handler;

use PhpParser;
use PhpParser\Node\Expr;
use Psalm;
use Psalm\CodeLocation;
use Psalm\IssueBuffer;
use Psalm\Plugin\EventHandler\AfterEveryFunctionCallAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterEveryFunctionCallAnalysisEvent;
use Psalm\Plugin\EventHandler\Event\FunctionParamsProviderEvent;
use Psalm\Plugin\EventHandler\Event\FunctionReturnTypeProviderEvent;
use Psalm\Plugin\EventHandler\FunctionParamsProviderInterface;
use Psalm\Plugin\EventHandler\FunctionReturnTypeProviderInterface;
use Psalm\Storage\FunctionLikeParameter;
use Psalm\Type;
use Psalm\Type\Atomic\TCallable;
use Psalm\Type\Atomic\TIntRange;
use Psalm\Type\Union;
use Psalm\WordPressPlugin\Hooks\CallArgument;
use Psalm\WordPressPlugin\Hooks\HookCallback;
use Psalm\WordPressPlugin\Hooks\HookName;
use Psalm\WordPressPlugin\Hooks\HookRegistry;
use Psalm\WordPressPlugin\Issue\DeprecatedHook;
use Psalm\WordPressPlugin\Issue\HookInvalidArgs;
use Psalm\WordPressPlugin\Issue\HookNotFound;

/**
 * Types and checks the calls of the hook functions, such as add_action() and apply_filters().
 */
final class HookCallHandler implements AfterEveryFunctionCallAnalysisInterface, FunctionParamsProviderInterface, FunctionReturnTypeProviderInterface
{
    /** Whether every documented parameter of a hook is required in do_action() and apply_filters(). */
    public static bool $requireAllParams = false;

    #[\Override]
    public static function afterEveryFunctionCallAnalysis(AfterEveryFunctionCallAnalysisEvent $event): void
    {
        $function_id = $event->getFunctionId();
        $hook_type = match ($function_id) {
            'apply_filters', 'apply_filters_ref_array', 'apply_filters_deprecated' => 'filter',
            'do_action', 'do_action_ref_array', 'do_action_deprecated' => 'action',
            // there are custom implementations of "deprecated_hook", e.g. for "wcs".
            default => str_ends_with($function_id, '_deprecated_hook') ? '' : null,
        };
        if ($hook_type === null) {
            return;
        }

        $statements_source = $event->getStatementsSource();
        $name = CallArgument::find($event->getExpr()->args, 0, $hook_type === '' ? 'hook' : 'hook_name');
        $hook_name = $name === null ? null : HookName::read($name, $event->getContext(), $statements_source, $statements_source->getNodeTypeProvider()->getType($name));
        if ($hook_name === null) {
            return;
        }

        if ($hook_type === '') {
            // hook type is irrelevant and won't be used when overriding
            // in case the hook is not registered yet, it will eventually be registered and the hook type and types will be set.
            HookRegistry::register($hook_name, [], '', true);
            return;
        }

        $is_deprecated = str_ends_with($function_id, '_deprecated');
        $hook = HookRegistry::$hooks[ $hook_name ] ?? HookRegistry::findByPattern($hook_name, $hook_type === 'action');
        if ($hook !== null) {
            if (! $is_deprecated && $hook['deprecated']) {
                $code_location = new CodeLocation($statements_source, $event->getExpr());
                $suggestion = $hook_type === 'filter' ? 'apply_filters_deprecated' : 'do_action_deprecated';
                IssueBuffer::accepts(
                    new DeprecatedHook(
                        'Hook "' . $hook_name . '" is deprecated. If you still need this, check if there is a replacement for it. Otherwise, if this is a 3rd party ' . $hook_type . ', you can remove it. If it is your own/custom, please use "' . $suggestion . '" here instead and add an "@deprecated new" comment in the phpdoc',
                        $code_location,
                    ),
                    $statements_source->getSuppressedIssues(),
                );
            }
            return;
        }

        // the arguments of one invocation say nothing about the ones of the others.
        HookRegistry::register($hook_name, [], $hook_type, $is_deprecated, true);
    }

    /**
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
            'do_action_ref_array',
            'do_action_deprecated',
            'apply_filters',
            'apply_filters_ref_array',
            'apply_filters_deprecated',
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
     * @return ?array<int, Psalm\Storage\FunctionLikeParameter>
     */
    #[\Override]
    public static function getFunctionParams(FunctionParamsProviderEvent $event): ?array
    {
        $function_id = $event->getFunctionId();
        if (! in_array($function_id, self::getFunctionIds(), true)) {
            return null;
        }

        // @todo not supported yet below
        if (in_array($function_id, [ 'do_action_ref_array', 'do_action_deprecated', 'apply_filters_ref_array', 'apply_filters_deprecated' ], true)) {
            return null;
        }

        $statements_source = $event->getStatementsSource();
        $code_location = $event->getCodeLocation();

        $is_action = $function_id === 'add_action';
        $is_action_not_filter = str_contains($function_id, 'action');
        $is_invoke = in_array($function_id, [ 'do_action', 'apply_filters' ], true);

        $context = $event->getContext();
        $call_args = $event->getCallArgs();
        $name = CallArgument::find($call_args, 0, 'hook_name');
        $hook_name = $name === null ? null : HookName::read($name, $context, $statements_source);
        if ($name === null || $hook_name === null) {
            return null;
        }

        $hook = HookRegistry::$hooks[ $hook_name ] ?? HookRegistry::findByPattern($hook_name, $is_action_not_filter);
        if ($hook === null && isset(HookRegistry::$guesses[ $hook_name ])) {
            $hook = [
                'hook_type' => $is_action_not_filter ? 'action' : 'filter',
                'types' => [],
                'deprecated' => false,
                'minimum_invoke_args' => null,
            ];
        }

        if (! $hook) {
            // if we declare/invoke the hook, the hook obviously exists: the stubbed params are used.
            // the collector may not have read a name only the analysis resolves, so "not found" proves nothing for it.
            $is_read_name = HookName::getPattern($name) !== null || HookName::getLiteral(
                $statements_source->getCodebase(),
                $name,
                $statements_source->getNamespace(),
                $statements_source->getFQCLN(),
            ) !== null;
            if (! $is_invoke && $code_location && $is_read_name) {
                IssueBuffer::accepts(
                    new HookNotFound(
                        'Hook "' . $hook_name . '" not found',
                        $code_location,
                    ),
                    $statements_source->getSuppressedIssues(),
                );
            }
            return null;
        }

        $hook_type = $hook['hook_type'];

        if ($is_action_not_filter && $hook_type !== 'action') {
            if ($code_location) {
                IssueBuffer::accepts(
                    new HookNotFound(
                        'Hook "' . $hook_name . '" is a filter not an action',
                        $code_location,
                    ),
                    $statements_source->getSuppressedIssues(),
                );
            }

            return null;
        }

        if (! $is_action_not_filter && $hook_type !== 'filter') {
            if ($code_location) {
                IssueBuffer::accepts(
                    new HookNotFound(
                        'Hook "' . $hook_name . '" is an action not a filter',
                        $code_location,
                    ),
                    $statements_source->getSuppressedIssues(),
                );
            }

            return null;
        }

        if (! $is_invoke && $hook['deprecated'] === true && $code_location) {
            IssueBuffer::accepts(
                new DeprecatedHook(
                    'Hook "' . $hook_name . '" is deprecated',
                    $code_location,
                ),
                $statements_source->getSuppressedIssues(),
            );
        }

        $hook_types = $hook['types'];
        $minimum_invoke_args = $hook['minimum_invoke_args'];
        // don't modify the param types for utility types, since the stubbed ones are fine.
        if ($is_invoke ? $minimum_invoke_args === null : ! in_array($function_id, [ 'add_action', 'add_filter' ], true)) {
            return null;
        }

        foreach ($call_args as $call_arg) {
            // the params of an invocation have no names, and an unpacked array can be any of the arguments.
            if ($call_arg->unpack || ($is_invoke && $call_arg->name !== null)) {
                return null;
            }
        }

        $max_params = count($hook_types);
        if ($is_invoke) {
            // the first argument is the hook name.
            $num_args = count($call_args) - 1;
            // more arguments than known: the collector could not read the name of this call.
            if ($num_args > $max_params || ($num_args === 0 && ! $is_action_not_filter)) {
                return null;
            }

            return [
                // generic non-empty string (don't use $hook_name, as it will report false positives for dynamic hook names that contain a variable).
                new FunctionLikeParameter('hook_name', false, Type::getNonEmptyString(), null, null, null, false),
                // when not all params should be required, we set all others to optional.
                ...self::getHookParams($hook_types, self::$requireAllParams === true ? $max_params : $num_args),
            ];
        }

        $callback = CallArgument::find($call_args, 1, 'callback');
        $accepted_args = CallArgument::find($call_args, 3, 'accepted_args');
        // null: unknown, all params are optional then.
        $num_args = match (true) {
            $accepted_args === null => 1,
            $accepted_args instanceof PhpParser\Node\Scalar\Int_ => $accepted_args->value,
            default => null,
        };

        // we must slice, to get the number of params matching the number of args, so it will report an error if the number is wrong.
        $hook_types = array_slice($hook_types, 0, $num_args);
        $has_all_params = count($hook_types) === $num_args;
        if ($minimum_invoke_args === null) {
            $num_args = null;
        }

        // all args that go above the minimum invoke args must be optional.
        $hook_params = self::getHookParams($hook_types, min($num_args ?? 0, $minimum_invoke_args ?? 0));

        $get_type = static fn(Expr $expr): ?Union => CallArgument::getType($expr, $context, $statements_source);

        // the default is 1 accepted arg, but this hook does not have any: WordPress passes an empty string to the callback,
        // which user functions ignore, but built-in ones don't.
        // if accepted args are provided psalm will report an InvalidArgument error by default already.
        if ($is_action && $max_params === 0 && $num_args !== null && $accepted_args === null && $callback !== null && $code_location) {
            $built_in = HookCallback::getBuiltInWithoutParams($callback, $get_type);
            if ($built_in !== null) {
                IssueBuffer::accepts(
                    new HookInvalidArgs(
                        'Hook "' . $hook_name . '" does not accept any args, but WordPress passes an empty string to the callback and the built-in function "' . $built_in . '" throws on it. Please pass 0 as 4th argument',
                        $code_location,
                    ),
                    $statements_source->getSuppressedIssues(),
                );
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
            $return_type = $hook['types'][0] ?? Type::getMixed();

            // for bool we can use 0, so "__return_true" and "__return_false" can be used without error, as for bool only (!) filters the previous value doesn't matter
            // allow this for "mixed" too, since it could be bool and we don't want to force types on badly/non-documented filters
            // same for single int type, where any previously filtered in values are often irrelevant.
            if ($return_type->isBool() || $return_type->isMixed() || $return_type->isInt()) {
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
            $args_type = $max_params === 0 || $min_args >= $max_params ? Type::getInt(false, $max_params) : new Union([ new TIntRange($min_args, $max_params) ]);
            $callable_types = [ new TCallable($hook_params, $return_type) ];
        }

        if ($num_args !== null && $accepted_args === null) {
            // WordPress passes 1 arg by default, which a callback without params ignores.
            $takes_no_params = match (true) {
                $hook_params === [] => true,
                $callback === null => null,
                default => HookCallback::takesNoParams($callback, $get_type, $statements_source),
            };

            if ($takes_no_params !== false) {
                $no_params_type = new TCallable([], $return_type);
                // a union loses the signature in the messages, so only use it if the callback is unknown.
                $callable_types = $takes_no_params ? [ $no_params_type ] : [ $no_params_type, ...$callable_types ];
            }
        }

        $return = [
            // the first argument of each FunctionLikeParameter must match the param name of the function to allow the use of named arguments.
            new FunctionLikeParameter('hook_name', false, Type::getNonEmptyString(), null, null, null, false),
            new FunctionLikeParameter('callback', false, new Union($callable_types), null, null, null, false),
            // $is_optional arg in FunctionLikeParameter is true by default, so we can just set type of int directly without null (since it's not nullable anyway)
            new FunctionLikeParameter('priority', false, Type::getInt()),
            new FunctionLikeParameter('accepted_args', false, $args_type),
        ];

        return $return;
    }

    /**
     * @param list<Union> $types
     * @return list<FunctionLikeParameter>
     */
    private static function getHookParams(array $types, int $required_count): array
    {
        $params = [];
        foreach ($types as $i => $type) {
            $params[] = new FunctionLikeParameter('param', false, $type, null, null, null, $i >= $required_count);
        }

        return $params;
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
        if ($hook_name === null) {
            return null;
        }

        $hook = HookRegistry::$hooks[ $hook_name ] ?? HookRegistry::findByPattern($hook_name, false);

        // if it's not a filter.
        if (isset($hook['hook_type']) && $hook['hook_type'] !== 'filter') {
            // can't happen unless there is a filter and an action with the same name
            // or a dynamic filter name matches an action name.
            return Type::getNull();
        }

        // add_filter callback must return the same type as the first documented parameter (2nd arg).
        return $hook['types'][0] ?? null;
    }
}
