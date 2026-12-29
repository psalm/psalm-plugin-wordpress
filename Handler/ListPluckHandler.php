<?php

namespace PsalmWordPress\Handler;

use Psalm\Codebase;
use Psalm\Plugin\EventHandler\Event\FunctionReturnTypeProviderEvent;
use Psalm\Plugin\EventHandler\FunctionReturnTypeProviderInterface;
use Psalm\Storage\ClassLikeStorage;
use Psalm\Type;
use Psalm\Type\Atomic;
use Psalm\Type\Atomic\Scalar;
use Psalm\Type\Atomic\TArray;
use Psalm\Type\Atomic\TInt;
use Psalm\Type\Atomic\TKeyedArray;
use Psalm\Type\Atomic\TLiteralFloat;
use Psalm\Type\Atomic\TLiteralInt;
use Psalm\Type\Atomic\TLiteralString;
use Psalm\Type\Atomic\TNamedObject;
use Psalm\Type\Atomic\TNonEmptyArray;
use Psalm\Type\Atomic\TNull;
use Psalm\Type\Atomic\TNumericString;
use Psalm\Type\Atomic\TObjectWithProperties;
use Psalm\Type\Atomic\TPropertiesOf;
use Psalm\Type\Atomic\TString;
use Psalm\Type\Union;

/**
 * Types `wp_list_pluck()`, mirroring `WP_List_Util::pluck()`
 */
final class ListPluckHandler implements FunctionReturnTypeProviderInterface
{
    private const PARAMS = ['input_list', 'field', 'index_key'];

    #[\Override]
    public static function getFunctionIds(): array
    {
        return ['wp_list_pluck'];
    }

    #[\Override]
    public static function getFunctionReturnType(FunctionReturnTypeProviderEvent $event): ?Union
    {
        $args = [];
        foreach ($event->getCallArgs() as $offset => $arg) {
            if ($arg->unpack) {
                return null;
            }

            $args[$arg->name?->name ?? self::PARAMS[$offset] ?? ''] = $arg->value;
        }

        if (! isset($args['input_list'], $args['field'])) {
            return null;
        }

        $source = $event->getStatementsSource();
        $node_types = $source->getNodeTypeProvider();
        $input_type = $node_types->getType($args['input_list']);
        if ($input_type === null) {
            return null;
        }

        $field_type = $node_types->getType($args['field']);
        $field = $field_type === null ? null : self::literalKey($field_type);

        // null: no index key, so the keys stay; false: a key that isn't known
        $index_key = null;
        if (isset($args['index_key'])) {
            $index_type = $node_types->getType($args['index_key']);
            $index_key = $index_type === null ? false : self::indexKey($index_type);
        }

        $result = null;
        foreach ($input_type->getAtomicTypes() as $atomic) {
            if (! $atomic instanceof TArray && ! $atomic instanceof TKeyedArray) {
                return null;
            }

            $plucked = self::pluck($atomic, $field, $index_key, $source->getCodebase());
            if ($plucked === null) {
                return null;
            }

            $result = Type::combineUnionTypes($result, $plucked);
        }

        return $result;
    }

    private static function literalKey(Union $type): int|string|null
    {
        if (count($type->getAtomicTypes()) !== 1) {
            return null;
        }

        $atomic = $type->getSingleAtomic();
        if (! $atomic instanceof TLiteralString && ! $atomic instanceof TLiteralInt) {
            return null;
        }

        // PHP turns numeric string keys into ints
        return array_key_first([$atomic->value => null]);
    }

    private static function indexKey(Union $type): int|string|false|null
    {
        if (count($type->getAtomicTypes()) === 1) {
            $atomic = $type->getSingleAtomic();
            if (
                $atomic instanceof TNull
                || $atomic instanceof Atomic\TFalse
                || (($atomic instanceof TLiteralString || $atomic instanceof TLiteralInt || $atomic instanceof TLiteralFloat) && ! $atomic->value)
            ) {
                return null;
            }
        }

        return self::literalKey($type) ?? false;
    }

    private static function pluck(
        TArray|TKeyedArray $input,
        int|string|null $field,
        int|string|false|null $index_key,
        Codebase $codebase,
    ): ?Union {
        [$key_type, $rows] = $input instanceof TKeyedArray
            ? [$input->getGenericKeyType(), $input->getGenericValueType()]
            : $input->type_params;

        if ($rows->isNever()) {
            return new Union([$input]);
        }

        // rows which are neither arrays nor objects are left out of the result
        $skips = false;
        $keeps = false;
        foreach ($rows->getAtomicTypes() as $row) {
            if ($row instanceof Scalar || $row instanceof TNull) {
                $skips = true;
            } else {
                $keeps = true;
            }
        }

        if (! $keeps) {
            return null;
        }

        $value_type = self::fieldType($rows, $field, false, $codebase);

        if ($index_key !== null) {
            $non_empty = ! $skips
                && ($input instanceof TKeyedArray ? $input->isNonEmpty() : $input instanceof TNonEmptyArray);
            $params = [
                $index_key === false
                    ? Type::getArrayKey()
                    : self::arrayKeyType(self::fieldType($rows, $index_key, true, $codebase)),
                $value_type,
            ];

            return new Union([$non_empty ? new TNonEmptyArray($params) : new TArray($params)]);
        }

        if ($skips) {
            return new Union([new TArray([$key_type, $value_type])]);
        }

        if ($input instanceof TArray) {
            return new Union([$input->setTypeParams([$key_type, $value_type])]);
        }

        $properties = array_map(
            static fn(Union $row): Union => self::fieldType($row, $field, false, $codebase)
                ->setPossiblyUndefined($row->possibly_undefined),
            $input->properties,
        );
        $fallback = $input->fallback_params;
        if ($fallback !== null) {
            $fallback[1] = self::fieldType($fallback[1], $field, false, $codebase);
        }

        $shape = TKeyedArray::make($properties, $input->class_strings, $fallback, $input->is_list);

        return new Union([$input->is_non_empty && $shape instanceof TKeyedArray ? $shape->setNonEmpty() : $shape]);
    }

    /**
     * @param bool $lacking_is_null whether to add null for a row which may lack the field, which matters for the index key only
     */
    private static function fieldType(Union $rows, int|string|null $field, bool $lacking_is_null, Codebase $codebase): Union
    {
        if ($field === null) {
            return Type::getMixed();
        }

        $result = null;
        foreach ($rows->getAtomicTypes() as $row) {
            if ($row instanceof Scalar || $row instanceof TNull) {
                continue;
            }

            if ($row instanceof TKeyedArray || $row instanceof TObjectWithProperties) {
                $type = $row->properties[$field] ?? Type::getMixed();
                // WordPress reads a missing key as null
                if ($type->possibly_undefined) {
                    $type = Type::combineUnionTypes($type->setPossiblyUndefined(false), Type::getNull());
                }
            } elseif ($row instanceof TArray && ! $row->isEmptyArray()) {
                $type = $row->type_params[1];
                if ($lacking_is_null) {
                    $type = Type::combineUnionTypes($type, Type::getNull());
                }
            } elseif ($row instanceof TNamedObject) {
                $type = self::propertyType($row->value, (string) $field, $lacking_is_null, $codebase);
            } else {
                $type = Type::getMixed();
            }

            $result = Type::combineUnionTypes($result, $type);
        }

        return $result ?? Type::getMixed();
    }

    /**
     * The type of a property as read from outside of the class
     */
    private static function propertyType(string $class, string $property, bool $lacking_is_null, Codebase $codebase): Union
    {
        $storage = self::classStorage($class, $codebase);
        if ($storage === null) {
            return Type::getMixed();
        }

        $type = $storage->pseudo_property_get_types['$' . $property] ?? null;
        $magic = $type !== null;

        if ($type === null) {
            $declaring_class = $storage->declaring_property_ids[$property] ?? null;
            $declared = $declaring_class === null
                ? null
                : self::classStorage($declaring_class, $codebase)?->properties[$property] ?? null;

            if (
                $declared === null
                || $declared->is_static
                || $declared->visibility !== TPropertiesOf::VISIBILITY_PUBLIC
            ) {
                return Type::getMixed();
            }

            $type = $declared->type;
        }

        // templates and `static` mean nothing outside of the class
        if ($type === null || $type->hasTemplateOrStatic() || $type->getTemplateTypes() !== []) {
            return Type::getMixed();
        }

        // isset() of a magic property is false without __isset()
        return $magic && $lacking_is_null ? Type::combineUnionTypes($type, Type::getNull()) : $type;
    }

    private static function classStorage(string $class, Codebase $codebase): ?ClassLikeStorage
    {
        try {
            return $codebase->classlike_storage_provider->get($class);
        } catch (\InvalidArgumentException) {
            // no such class
            return null;
        }
    }

    private static function arrayKeyType(Union $field_type): Union
    {
        $result = null;
        foreach ($field_type->getAtomicTypes() as $atomic) {
            $result = Type::combineUnionTypes($result, match (true) {
                // a row without the field gets the next int key
                $atomic instanceof TNull => Type::getInt(),
                $atomic instanceof TInt,
                $atomic instanceof TString && ! $atomic instanceof TNumericString
                    && ! ($atomic instanceof TLiteralString && is_numeric($atomic->value)) => new Union([$atomic]),
                default => Type::getArrayKey(),
            });
        }

        return $result;
    }
}
