<?php

namespace PsalmWordPress\Handler;

use Psalm\Plugin\EventHandler\Event\FunctionReturnTypeProviderEvent;
use Psalm\Plugin\EventHandler\FunctionReturnTypeProviderInterface;
use Psalm\Type;
use Psalm\Type\Atomic\TArray;
use Psalm\Type\Atomic\TInt;
use Psalm\Type\Atomic\TKeyedArray;
use Psalm\Type\Atomic\TLiteralString;
use Psalm\Type\Atomic\TNonEmptyArray;
use Psalm\Type\Union;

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

        if (!isset($params['args'])) {
            return null;
        }

        $types = $event->getStatementsSource()->getNodeTypeProvider();
        $args_type = $types->getType($params['args']);
        // strings and objects are parsed into an array of unknown keys
        $args = self::getArrays($args_type);
        $defaults_type = isset($params['defaults']) ? $types->getType($params['defaults']) : null;
        // WordPress merges only truthy defaults; otherwise the int keys are not renumbered
        $merges = isset($params['defaults']) && !$defaults_type?->isAlwaysFalsy();
        $defaults = $merges ? self::getArrays($defaults_type) : [];
        if ($args === null || $defaults === null) {
            return Type::getArray();
        }

        if (!$merges) {
            return $args_type;
        }

        $result = null;
        foreach ($defaults as $default) {
            foreach ($args as $arg) {
                $result = Type::combineUnionTypes($result, $default->isFalsy() ? new Union([$arg]) : self::merge($default, $arg));
            }
        }

        return $result;
    }

    /**
     * @return list<TArray|TKeyedArray>|null null when the type is not surely an array
     */
    private static function getArrays(?Union $type): ?array
    {
        $arrays = [];
        foreach ($type?->getAtomicTypes() ?? [] as $atomic) {
            if ($atomic instanceof TKeyedArray) {
                $arrays = [...$arrays, ...$atomic->getDisjointMembers()];
            } elseif ($atomic instanceof TArray) {
                $arrays[] = $atomic;
            } else {
                return null;
            }
        }

        return $arrays ?: null;
    }

    private static function merge(TArray|TKeyedArray $defaults, TArray|TKeyedArray $args): Union
    {
        [$properties, $defaults_rest, $class_strings] = self::getParts($defaults);
        [$args_properties, $args_rest, $args_class_strings] = self::getParts($args);

        // array_merge() renumbers int keys, which is not modelled
        foreach ([...array_keys($properties), ...array_keys($args_properties)] as $key) {
            if (is_int($key)) {
                return Type::getArray();
            }
        }

        // an unknown key of the args may overwrite a default
        if ($args_rest !== null) {
            foreach (array_diff_key($properties, $args_properties) as $key => $type) {
                if (self::canHoldKey($args_rest[0], (string) $key)) {
                    $properties[$key] = Type::combineUnionTypes($type, $args_rest[1], possibly_undefined: $type->possibly_undefined);
                }
            }
        }

        foreach ($args_properties as $key => $type) {
            $default = $properties[$key] ?? null;
            if ($type->possibly_undefined && $default !== null) {
                $type = Type::combineUnionTypes($default, $type, possibly_undefined: $default->possibly_undefined);
            } elseif ($type->possibly_undefined && $defaults_rest !== null && self::canHoldKey($defaults_rest[0], (string) $key)) {
                $type = Type::combineUnionTypes($defaults_rest[1], $type, possibly_undefined: true);
            }

            $properties[$key] = $type;
        }

        $rest = $defaults_rest ?? $args_rest;
        if ($rest !== null) {
            $other = $args_rest ?? $rest;
            $rest = [
                $rest[0]->isString() && $other[0]->isString()
                    ? Type::combineUnionTypes($rest[0], $other[0])
                    : Type::getArrayKey(),
                Type::combineUnionTypes($rest[1], $other[1]),
            ];
        }

        if ($properties) {
            $array = TKeyedArray::make($properties, $class_strings + $args_class_strings ?: null, $rest);
            $truthy = $array instanceof TKeyedArray && ($defaults->isTruthy() || $args->isTruthy());

            return new Union([$truthy ? $array->setNonEmpty() : $array]);
        }

        // both sides are empty arrays without a rest
        return $rest === null
            ? Type::getEmptyArray()
            : new Union([$defaults->isTruthy() || $args->isTruthy() ? new TNonEmptyArray($rest) : new TArray($rest)]);
    }

    private static function canHoldKey(Union $key_type, string $key): bool
    {
        foreach ($key_type->getAtomicTypes() as $atomic) {
            if (!$atomic instanceof TInt && (!$atomic instanceof TLiteralString || $atomic->value === $key)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{array<array-key, Union>, array{Union, Union}|null, array<string, bool>} the known keys, the key
     *     and value of the rest, and the keys which are class strings
     */
    private static function getParts(TArray|TKeyedArray $array): array
    {
        return $array instanceof TKeyedArray
            ? [$array->properties, $array->fallback_params, $array->class_strings ?? []]
            : [[], $array->isEmptyArray() ? null : $array->type_params, []];
    }
}
