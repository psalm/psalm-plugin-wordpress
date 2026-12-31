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
use Psalm\Storage\FunctionLikeStorage;
use Psalm\Type;
use Psalm\Type\Atomic\TCallable;
use Psalm\Type\Atomic\TIntRange;
use Psalm\Type\Atomic\TNamedObject;
use Psalm\Type\Union;
use Psalm\WordPressPlugin\Hooks\CallArgument;
use Psalm\WordPressPlugin\Hooks\DeprecatedCoreHooks;
use Psalm\WordPressPlugin\Hooks\Hook;
use Psalm\WordPressPlugin\Hooks\HookCallback;
use Psalm\WordPressPlugin\Hooks\HookKind;
use Psalm\WordPressPlugin\Hooks\HookName;
use Psalm\WordPressPlugin\Hooks\HookRegistry;
use Psalm\WordPressPlugin\Issue\DeprecatedHook;
use Psalm\WordPressPlugin\Issue\HookInvalidArgs;
use Psalm\WordPressPlugin\Issue\HookNameCollision;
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

    /** Filters that WordPress lets return false to turn something off, although it documents another type. */
    private const FALSE_RETURN_FILTERS = [
        'admin_email_check_interval',
        'big_image_size_threshold',
        'block_core_navigation_render_fallback',
        'old_slug_redirect_url',
        'redirect_canonical',
        'script_loader_src',
        'style_loader_src',
        'widget_display_callback',
        'widget_form_callback',
        'widget_update_callback',
        'wp_redirect',
        'wp_sitemaps_stylesheet_index_url',
        'wp_sitemaps_stylesheet_url',
        'wpmu_welcome_user_notification',
    ];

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

        if ($hook->isDeprecated && ! $is_deprecated && ! HookRegistry::hasDeprecationNotice($hook_name)) {
            [ $kind_name, $suggestion ] = $kind === HookKind::Filter ? [ 'filter', 'apply_filters_deprecated' ] : [ 'action', 'do_action_deprecated' ];
            self::reportDeprecated(
                $statements_source,
                $hook_name,
                new CodeLocation($statements_source, $event->getExpr()),
                'Hook "' . $hook_name . '" is deprecated. If you still need this, check if there is a replacement for it. Otherwise, if this is a 3rd party ' . $kind_name . ', you can remove it. If it is your own/custom, please use "' . $suggestion . '" here instead and add an "@deprecated new" comment in the phpdoc',
            );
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
        // an action has the same name, or only a call to "_deprecated_hook" names the hook: its types say nothing here.
        $hook = $hook_name === null || HookRegistry::hasCollision($hook_name) ? null : HookRegistry::find($hook_name, HookKind::Filter);
        if ($hook === null || $hook->kind !== HookKind::Filter) {
            return null;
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

        $other_kind = $kind === HookKind::Action ? HookKind::Filter : HookKind::Action;
        // do_action_deprecated() and apply_filters_deprecated() keep an old name for others
        if ($is_invocation && $code_location && ! str_ends_with($event->getFunctionId(), '_deprecated') && HookRegistry::wasCollectedAs($hook_name, $other_kind)) {
            $also = $other_kind === HookKind::Action ? 'an action' : 'a filter';
            self::report($statements_source, new HookNameCollision("Hook \"$hook_name\" is also $also, and WordPress runs the callbacks of both. Use another name", $code_location));
        }

        // the registry has the types of one kind only, and the order of the files decides which
        if (HookRegistry::hasCollision($hook_name)) {
            return null;
        }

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
            $has_other_kind = $is_alias && HookRegistry::find($hook_name, $other_kind) !== null;
            if ($similar_name !== null || ($collected_name !== null && self::$reportAllUnknownHooks && ! $has_other_kind)) {
                $suggestion = $similar_name === null ? '' : '. Did you mean "' . $similar_name . '"?';
                self::report($statements_source, new HookNotFound('Hook "' . $hook_name . '" not found' . $suggestion, $code_location));
            }

            return null;
        }

        // null: only a "_deprecated_hook" call names it, so it can be of this kind.
        if ($hook->kind !== null && $hook->kind !== $kind && ! $is_alias) {
            // WordPress counts the two kinds of a name apart, and an invocation is the proof that its kind exists.
            if (! $is_invocation && $code_location && ! HookRegistry::hasKind($hook_name, $kind)) {
                $mismatch = $kind === HookKind::Action ? 'a filter not an action' : 'an action not a filter';
                self::report($statements_source, new HookNotFound('Hook "' . $hook_name . '" is ' . $mismatch, $code_location));
            }

            return null;
        }

        // a plugin asks has_action() or has_filter() whether somebody still uses the hook, to warn then. remove_action()
        // and remove_filter() take away the callback of somebody else, who chose the hook.
        if (! $is_invocation && $hook->isDeprecated && $code_location && preg_match('/^(has|remove)_/', $event->getFunctionId()) !== 1) {
            self::reportDeprecated($statements_source, $hook_name, $code_location, 'Hook "' . $hook_name . '" is deprecated');
        }

        // only a "_deprecated_hook" call names it: nothing is known about its callbacks.
        return $hook->kind === null ? null : $hook;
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
        $codebase = $statements_source->getCodebase();
        $is_action = $hook->kind === HookKind::Action;
        $accepted_args = CallArgument::find($call_args, 3, 'accepted_args');
        // null: unknown, all params are optional then.
        $num_args = match (true) {
            $accepted_args === null => 1,
            $accepted_args instanceof PhpParser\Node\Scalar\Int_ => $accepted_args->value,
            default => null,
        };

        $callback = CallArgument::find($call_args, 1, 'callback');
        $is_closure = $callback instanceof Expr\Closure || $callback instanceof Expr\ArrowFunction;
        $built_in = $callback === null ? null : HookCallback::getBuiltIn($callback, $event->getContext(), $statements_source);
        $storage = $callback === null || $built_in !== null ? null : HookCallback::getStorage($callback, $event->getContext(), $statements_source);
        $callback_params = self::getCallbackParams($hook, $num_args, $callback, $storage, $codebase);

        $min_args = 0;
        if ($is_action) {
            // WordPress discards the value. Even void is too strict: a callback without a declared return type is reported.
            $return_type = null;
        } else {
            // technically 0 is allowed for add_filter, however it doesn't make sense since any previously filtered values would not be used and this is the wrong way to use a filter.
            $min_args = 1;
            // add_filter callback must return the same type as the first documented parameter (2nd arg).
            $value_type = $hook->types[0] ?? Type::getMixed();
            $return_type = self::getExpectedType($value_type, $storage?->return_type, $codebase);
            $may_return_false = in_array($hook_name, self::FALSE_RETURN_FILTERS, true);
            if ($may_return_false) {
                $return_type = Type::combineUnionTypes($return_type, Type::getFalse());
            }

            // a filter of a bool can replace the value without reading it, so 0 works with "__return_true" and "__return_false", also if the value can be something else too
            // allow this for "mixed" too, since it could be bool and we don't want to force types on badly/non-documented filters
            // same for single int type, where any previously filtered in values are often irrelevant.
            if ($may_return_false || $value_type->hasBool() || $value_type->isMixed() || $value_type->isInt()) {
                $min_args = 0;
            }
        }

        if ($num_args === null || $hook->minimumInvokeArgs === null) {
            $args_type = Type::getInt();
            // null params: the number of params can't be checked, the return type of a filter still can.
            $callable_types = [ new TCallable(null, $return_type) ];
            // the params of a closure take their types from the hook. Psalm does not check the return type of a string against a union.
            if ($is_closure) {
                $other_params = count($callback_params) === $num_args ? [] : [ new FunctionLikeParameter('params', false, Type::getMixed(), is_variadic: true) ];
                $callable_types[] = new TCallable([ ...$callback_params, ...$other_params ], $return_type);
            }
        } else {
            // more than the hook has is fine: WordPress passes what exists.
            $args_type = new Union([ new TIntRange($min_args, null) ]);
            $callable_types = [ new TCallable($callback_params, $return_type) ];

            // WordPress passes an empty string then, which user functions without params ignore, but built-in ones don't.
            $passes_empty_string = $is_action && $hook->types === [] && $num_args > 0;
            if ($passes_empty_string && $built_in?->getNumberOfParameters() === 0 && $code_location) {
                self::report($statements_source, new HookInvalidArgs(
                    'Hook "' . $hook_name . '" does not accept any args, but WordPress passes an empty string to the callback and the built-in function "' . $built_in->name . '" throws on it. Please pass 0 as 4th argument',
                    $code_location,
                ));
            }

            // an unknown callback may declare no params. A union loses the signature in the messages, so the others don't get it.
            if ($storage === null && ! $is_closure && ($built_in === null || $passes_empty_string)) {
                $callable_types[] = new TCallable([], $return_type);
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
     * The params that a callback of the hook has to accept.
     *
     * @param ?int $num_args the accepted_args, null if unknown
     * @param ?FunctionLikeStorage $storage of the callback, null if it is a closure, a built-in function or unknown
     * @return list<FunctionLikeParameter>
     */
    private static function getCallbackParams(Hook $hook, ?int $num_args, ?Expr $callback, ?FunctionLikeStorage $storage, Codebase $codebase): array
    {
        // an action without args passes an empty string. Its type is not compared with the callback.
        $types = $hook->kind === HookKind::Action && $hook->types === [] ? [ Type::getMixed() ] : $hook->types;
        // WordPress passes no more than what exists, and PHP ignores the args that a user function does not declare.
        $types = array_slice($types, 0, $num_args);
        $types = array_slice($types, 0, $storage === null ? null : count($storage->params));

        $closure_params = $callback instanceof Expr\Closure || $callback instanceof Expr\ArrowFunction ? $callback->params : [];
        foreach ($types as $i => $type) {
            // a closure param without a native type takes the one of the hook, which comes from a docblock.
            $types[$i] = isset($closure_params[$i]) && $closure_params[$i]->type === null
                ? $type->setFromDocblock()
                : self::getExpectedType($type, $storage?->params[$i]->type, $codebase);
        }

        // all args that go above the minimum invoke args must be optional.
        return self::getHookParams($types, max(1, $hook->minimumInvokeArgs ?? 0), $hook->passesReferences);
    }

    /**
     * The type to expect from a callback. The hook or the callback can name a class that does not exist, such as
     * "WP_User" in a namespace. Psalm reports it there, and a comparison says nothing then.
     *
     * @param Union $type of the hook
     * @param ?Union $declared the type of the callback at this position
     */
    private static function getExpectedType(Union $type, ?Union $declared, Codebase $codebase): Union
    {
        foreach ([ ...$type->getAtomicTypes(), ...($declared?->getAtomicTypes() ?? []) ] as $atomic) {
            if ($atomic instanceof TNamedObject && ! $codebase->classOrInterfaceOrEnumExists($atomic->value)) {
                return Type::getMixed();
            }
        }

        return $type;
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
     * @param string $message for a hook that WordPress did not deprecate
     */
    private static function reportDeprecated(StatementsSource $statements_source, string $hook_name, CodeLocation $code_location, string $message): void
    {
        $replacement = DeprecatedCoreHooks::getReplacement($hook_name);
        if ($replacement !== null) {
            $code = $statements_source->getCodebase()->getFileContents($statements_source->getFilePath());
            if (DeprecatedCoreHooks::isUsedOnPurpose($hook_name, $code)) {
                return;
            }

            $message = 'Hook "' . $hook_name . '" is deprecated, use "' . $replacement . '"';
        }

        self::report($statements_source, new DeprecatedHook($message, $code_location));
    }

    private static function report(StatementsSource $statements_source, PluginIssue $issue): void
    {
        IssueBuffer::accepts($issue, $statements_source->getSuppressedIssues());
    }
}
