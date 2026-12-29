<?php

namespace Psalm\WordPressPlugin\Handler;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use Psalm\Internal\Provider\ReturnTypeProvider\ArrayMergeReturnTypeProvider;
use Psalm\Plugin\EventHandler\Event\FunctionReturnTypeProviderEvent;
use Psalm\Plugin\EventHandler\FunctionReturnTypeProviderInterface;
use Psalm\Type;
use Psalm\Type\Atomic\TKeyedArray;
use Psalm\Type\Union;

/**
 * Types `wp_parse_args( $args, $defaults )` of arrays as `array_merge( $defaults, $args )`, which it calls
 *
 * @internal
 */
final class ParseArgsHandler implements FunctionReturnTypeProviderInterface
{
    #[\Override]
    public static function getFunctionIds(): array
    {
        return ['wp_parse_args'];
    }

    #[\Override]
    public static function getFunctionReturnType(FunctionReturnTypeProviderEvent $event): ?Union
    {
        $params = [];
        foreach ($event->getCallArgs() as $position => $arg) {
            if ($arg->unpack) {
                return null;
            }

            $params[$arg->name?->name ?? ['args', 'defaults'][$position] ?? ''] = $arg->value;
        }

        $source = $event->getStatementsSource();
        $args_type = isset($params['args']) ? $source->getNodeTypeProvider()->getType($params['args']) : null;
        // strings and objects are parsed into an array of unknown keys
        if (!$args_type?->isArray()) {
            return null;
        }

        $defaults_type = isset($params['defaults']) ? $source->getNodeTypeProvider()->getType($params['defaults']) : Type::getEmptyArray();
        if (!isset($params['defaults']) || $defaults_type?->isAlwaysFalsy()) {
            return $args_type;
        }

        $merged_type = ArrayMergeReturnTypeProvider::getFunctionReturnType(new FunctionReturnTypeProviderEvent(
            $source,
            'array_merge',
            new FuncCall(new Name('array_merge'), [new Arg($params['defaults']), new Arg($params['args'])]),
            $event->getContext(),
            $event->getCodeLocation(),
        ));

        if (
            $merged_type === null
            || $defaults_type?->isAlwaysTruthy()
            || $source->getCodebase()->isTypeContainedByType($args_type, $merged_type)
        ) {
            return $merged_type;
        }

        // empty defaults are not merged, so the int keys of the args may stay
        foreach ($args_type->getAtomicTypes() as $array) {
            if ($array instanceof TKeyedArray) {
                return null;
            }
        }

        return Type::combineUnionTypes($merged_type, $args_type);
    }
}
