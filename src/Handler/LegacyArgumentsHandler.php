<?php

namespace Psalm\WordPressPlugin\Handler;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use Psalm\CodeLocation;
use Psalm\IssueBuffer;
use Psalm\Plugin\EventHandler\AfterEveryFunctionCallAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterEveryFunctionCallAnalysisEvent;
use Psalm\Plugin\EventHandler\Event\FunctionReturnTypeProviderEvent;
use Psalm\Plugin\EventHandler\FunctionReturnTypeProviderInterface;
use Psalm\Type;
use Psalm\Type\Atomic;
use Psalm\Type\Atomic\TArray;
use Psalm\Type\Atomic\TKeyedArray;
use Psalm\Type\Atomic\TLiteralString;
use Psalm\Type\Atomic\TString;
use Psalm\Type\Union;
use Psalm\WordPressPlugin\Issue\LegacyArguments;
use Psalm\WordPressPlugin\ProjectFunction;

/**
 * Reports a query string instead of an array of arguments, and the old form `get_terms( $taxonomy, $args )`.
 *
 * The stubs choose some return types by the keys of the array. For the old forms they allow every result, so this gives
 * the default one, or `mixed` when the arguments may ask for another one.
 *
 * @internal
 */
final class LegacyArgumentsHandler implements AfterEveryFunctionCallAnalysisInterface, FunctionReturnTypeProviderInterface
{
    /** The functions that ParameterTypeHandler lets take a string, and whether it can be a taxonomy */
    private const FUNCTIONS = [
        'get_comments' => false,
        'get_pages' => false,
        'get_terms' => true,
        'get_users' => false,
        'paginate_comments_links' => false,
        'wp_count_terms' => true,
        'wp_list_comments' => false,
    ];

    /** The results without `fields` and `count` */
    private const DEFAULT_RESULTS = [
        'get_comments' => 'array<int, WP_Comment>',
        'get_terms' => 'array<int, WP_Term>|WP_Error',
        'get_users' => 'array<int, WP_User>',
    ];

    #[\Override]
    public static function afterEveryFunctionCallAnalysis(AfterEveryFunctionCallAnalysisEvent $event): void
    {
        $function = $event->getFunctionId();
        $takes_taxonomy = self::FUNCTIONS[strtolower($function)] ?? null;
        if ($takes_taxonomy === null || $event->getExpr()->isFirstClassCallable()) {
            return;
        }

        $source = $event->getStatementsSource();
        $params = self::getParams($event->getExpr()->getArgs());
        $types = $source->getNodeTypeProvider();
        $args = isset($params['args']) ? $types->getType($params['args']) : null;
        // an empty string is the same as no arguments
        if ($args === null || $args->isAlwaysFalsy() || ProjectFunction::isDeclared($function, $event->getExpr(), $source, $event->getCodebase())) {
            return;
        }

        $is_taxonomy = $takes_taxonomy;
        $old_args = isset($params['deprecated']) ? $types->getType($params['deprecated']) : null;
        $has_old_args = isset($params['deprecated']) && ! $old_args?->isAlwaysFalsy();
        foreach ($args->getAtomicTypes() as $atomic) {
            // get_terms( [ 'taxonomy' => ... ], $args ): WordPress reads the keys of the first array as taxonomies
            $is_mix = $function === 'get_terms' && $atomic instanceof TKeyedArray && ! $atomic->is_list && $old_args?->isAlwaysTruthy();
            if (! $atomic instanceof TString && ! $is_mix) {
                return;
            }

            $is_taxonomy = $is_taxonomy && ($has_old_args || $atomic instanceof TLiteralString && ! str_contains($atomic->value, '='));
        }

        IssueBuffer::accepts(
            new LegacyArguments(
                $is_taxonomy
                    ? "Pass the taxonomy of $function() in the array of arguments: $function( [ 'taxonomy' => ... ] )"
                    : "Pass the arguments of $function() as an array, not as a string",
                new CodeLocation($source, $event->getExpr()),
            ),
            $source->getSuppressedIssues(),
        );
    }

    #[\Override]
    public static function getFunctionIds(): array
    {
        return array_keys(self::DEFAULT_RESULTS);
    }

    #[\Override]
    public static function getFunctionReturnType(FunctionReturnTypeProviderEvent $event): ?Union
    {
        $params = self::getParams($event->getCallArgs());
        if ($params === null) {
            return null;
        }

        $types = $event->getStatementsSource()->getNodeTypeProvider();
        $old_args = isset($params['deprecated']) ? $types->getType($params['deprecated']) : null;
        // WordPress ignores an empty `$deprecated`, and reads `$args` then
        $old_form = isset($params['deprecated']) && !$old_args?->isAlwaysFalsy();

        $read = $old_form ? [$old_args] : [];
        if (!$old_form || !$old_args?->isAlwaysTruthy()) {
            $args = isset($params['args']) ? $types->getType($params['args']) : null;
            // the stubs know what an array of arguments returns
            if (!$old_form && !$args?->hasString()) {
                return null;
            }

            $read[] = $args;
        }

        foreach ($read as $type) {
            if ($type === null) {
                return null;
            }

            foreach ($type->getAtomicTypes() as $atomic) {
                if (!self::keepsDefault($atomic)) {
                    return $event->getFunctionId() === 'get_users' ? Type::parseString('array<int, mixed>')->setFromDocblock() : Type::getMixed();
                }
            }
        }

        return Type::parseString(self::DEFAULT_RESULTS[$event->getFunctionId()])->setFromDocblock();
    }

    /**
     * @param array<Arg> $call_args
     * @return ?array<string, Expr> by the name of the parameter, null if the call unpacks an array
     */
    private static function getParams(array $call_args): ?array
    {
        $params = [];
        foreach ($call_args as $position => $arg) {
            if ($arg->unpack) {
                return null;
            }

            $params[$arg->name->name ?? ['args', 'deprecated'][$position] ?? ''] = $arg->value;
        }

        return $params;
    }

    private static function keepsDefault(Atomic $args): bool
    {
        if ($args instanceof TLiteralString) {
            // not parse_str(): Psalm turns its warning about a long string into an exception
            return preg_match('/(?:^|&)\s*(?:fields|count)(?:[=&\[]|$)/', urldecode($args->value)) !== 1;
        }

        if ($args instanceof TKeyedArray && $args->fallback_params === null) {
            $keys = $args->properties;
        } else {
            return $args instanceof TArray && $args->isEmptyArray();
        }

        return !isset($keys['fields']) && !isset($keys['count']);
    }
}
