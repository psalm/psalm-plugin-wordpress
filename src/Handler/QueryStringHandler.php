<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\Plugin\EventHandler\Event\FunctionReturnTypeProviderEvent;
use Psalm\Plugin\EventHandler\FunctionReturnTypeProviderInterface;
use Psalm\Type;
use Psalm\Type\Atomic;
use Psalm\Type\Atomic\TArray;
use Psalm\Type\Atomic\TKeyedArray;
use Psalm\Type\Atomic\TLiteralString;
use Psalm\Type\Union;

/**
 * The stubs choose these return types by the keys of an array of arguments. For a query string and for the old form
 * `get_terms( $taxonomy, $args )` they allow every result, so this gives the default one, or `mixed` when the arguments
 * may ask for another one
 *
 * @internal
 */
final class QueryStringHandler implements FunctionReturnTypeProviderInterface
{
    /** The results without `fields` and `count` */
    private const DEFAULT_RESULTS = [
        'get_comments' => 'array<int, WP_Comment>',
        'get_terms' => 'array<int, WP_Term>|WP_Error',
        'get_users' => 'array<int, WP_User>',
    ];

    #[\Override]
    public static function getFunctionIds(): array
    {
        return array_keys(self::DEFAULT_RESULTS);
    }

    #[\Override]
    public static function getFunctionReturnType(FunctionReturnTypeProviderEvent $event): ?Union
    {
        $params = [];
        foreach ($event->getCallArgs() as $position => $arg) {
            if ($arg->unpack) {
                return null;
            }

            $params[$arg->name?->name ?? ['args', 'deprecated'][$position] ?? ''] = $arg->value;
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
                    return Type::getMixed();
                }
            }
        }

        return Type::parseString(self::DEFAULT_RESULTS[$event->getFunctionId()])->setFromDocblock();
    }

    private static function keepsDefault(Atomic $args): bool
    {
        if ($args instanceof TLiteralString) {
            // as wp_parse_args() reads a query string
            parse_str($args->value, $keys);
        } elseif ($args instanceof TKeyedArray && $args->fallback_params === null) {
            $keys = $args->properties;
        } else {
            return $args instanceof TArray && $args->isEmptyArray();
        }

        return !isset($keys['fields']) && !isset($keys['count']);
    }
}
