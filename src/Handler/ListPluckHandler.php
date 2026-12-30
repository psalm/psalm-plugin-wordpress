<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\Codebase;
use Psalm\Internal\Type\TypeExpander;
use Psalm\Plugin\EventHandler\Event\FunctionReturnTypeProviderEvent;
use Psalm\Plugin\EventHandler\FunctionReturnTypeProviderInterface;
use Psalm\Type;
use Psalm\Type\Atomic\Scalar;
use Psalm\Type\Atomic\TArray;
use Psalm\Type\Atomic\TInt;
use Psalm\Type\Atomic\TKeyedArray;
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
 *
 * @internal
 */
final class ListPluckHandler implements FunctionReturnTypeProviderInterface
{
    #[\Override]
    public static function getFunctionIds(): array
    {
        return ['wp_list_pluck'];
    }

    #[\Override]
    public static function getFunctionReturnType(FunctionReturnTypeProviderEvent $event): ?Union
    {
        $source = $event->getStatementsSource();
        $args = [];
        foreach ($event->getCallArgs() as $position => $arg) {
            if ($arg->unpack) {
                return null;
            }

            $args[$arg->name?->name ?? ['input_list', 'field', 'index_key'][$position] ?? '']
                = $source->getNodeTypeProvider()->getType($arg->value) ?? Type::getMixed();
        }

        if (!isset($args['input_list'], $args['field']) || !$args['input_list']->isSingleAtomic()) {
            return null;
        }

        $input = $args['input_list']->getSingleAtomic();
        if (!$input instanceof TArray && !$input instanceof TKeyedArray) {
            return null;
        }

        [$key_type, $rows] = $input instanceof TKeyedArray
            ? [$input->getGenericKeyType(), $input->getGenericValueType()]
            : $input->type_params;
        if ($rows->isNever()) {
            return $args['input_list'];
        }

        $codebase = $source->getCodebase();
        $pluck = static fn(Union $row): Union => self::getFieldType($row, $args['field'], false, $codebase);
        $index_key = $args['index_key'] ?? Type::getNull();
        // rows which are neither arrays nor objects are left out of the result
        $skips = array_filter($rows->getAtomicTypes(), static fn($row): bool => $row instanceof Scalar || $row instanceof TNull) !== [];

        if ($skips || !$index_key->isAlwaysFalsy()) {
            $keys = null;
            foreach ($index_key->getAtomicTypes() as $index) {
                $keys = Type::combineUnionTypes($keys, $index->isFalsy()
                    ? $key_type
                    : self::toKeyType(self::getFieldType($rows, new Union([$index]), true, $codebase)));
            }

            $params = [$keys, $pluck($rows)];

            return new Union([!$skips && $input->isTruthy() ? new TNonEmptyArray($params) : new TArray($params)]);
        }

        if ($input instanceof TArray) {
            return new Union([$input->setTypeParams([$key_type, $pluck($rows)])]);
        }

        $shape = TKeyedArray::make(
            array_map(static fn(Union $row): Union => $pluck($row)->setPossiblyUndefined($row->possibly_undefined), $input->properties),
            $input->class_strings,
            $input->fallback_params ? [$input->fallback_params[0], $pluck($input->fallback_params[1])] : null,
            $input->is_list,
        );

        return new Union([$input->is_non_empty && $shape instanceof TKeyedArray ? $shape->setNonEmpty() : $shape]);
    }

    /**
     * @param bool $may_lack whether to add null for a row which may lack the field, which matters for the index key only
     */
    private static function getFieldType(Union $rows, Union $fields, bool $may_lack, Codebase $codebase): Union
    {
        $result = null;
        foreach ($fields->getAtomicTypes() as $field) {
            if (!$field instanceof TLiteralString && !$field instanceof TLiteralInt) {
                return Type::getMixed();
            }

            foreach ($rows->getAtomicTypes() as $row) {
                if ($row instanceof Scalar || $row instanceof TNull) {
                    continue;
                }

                $type = match (true) {
                    $row instanceof TKeyedArray, $row instanceof TObjectWithProperties => $row->properties[$field->value] ?? null,
                    $row instanceof TArray && !$row->isEmptyArray() => $row->type_params[1]->setPossiblyUndefined($may_lack),
                    $row instanceof TNamedObject => self::getPropertyType($row->value, (string) $field->value, $may_lack, $codebase),
                    default => null,
                } ?? Type::getMixed();
                // WordPress reads a missing key as null
                $result = Type::combineUnionTypes($result, $type->possibly_undefined
                    ? Type::combineUnionTypes($type->setPossiblyUndefined(false), Type::getNull())
                    : $type);
            }
        }

        return $result ?? Type::getMixed();
    }

    /**
     * The type of a property as read from outside of the class
     */
    private static function getPropertyType(string $class, string $property, bool $may_lack, Codebase $codebase): ?Union
    {
        $storage = $codebase->classlikes->getStorageFor($class);
        // isset() of a magic property is false without __isset()
        $type = ($storage?->pseudo_property_get_types['$' . $property] ?? null)?->setPossiblyUndefined($may_lack);
        if ($type === null) {
            $storage = $codebase->classlikes->getStorageFor($storage?->declaring_property_ids[$property] ?? '');
            $declared = $storage?->properties[$property] ?? null;
            $type = $declared?->visibility === TPropertiesOf::VISIBILITY_PUBLIC && !$declared->is_static ? $declared->type : null;
        }

        if ($storage === null || $type === null) {
            return null;
        }

        $type = TypeExpander::expandUnion($codebase, $type, $storage->name, $class, $storage->parent_class);

        // templates and `static` mean nothing outside of the class
        return $type->hasTemplateOrStatic() || $type->getTemplateTypes() !== [] ? null : $type;
    }

    private static function toKeyType(Union $field_type): Union
    {
        $result = null;
        foreach ($field_type->getAtomicTypes() as $atomic) {
            $result = Type::combineUnionTypes($result, match (true) {
                // a row without the field gets the next int key
                $atomic instanceof TNull => Type::getInt(),
                $atomic instanceof TInt,
                $atomic instanceof TString && !$atomic instanceof TNumericString
                    && !($atomic instanceof TLiteralString && is_numeric($atomic->value)) => new Union([$atomic]),
                default => Type::getArrayKey(),
            });
        }

        return $result;
    }
}
