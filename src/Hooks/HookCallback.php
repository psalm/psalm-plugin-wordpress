<?php

namespace Psalm\WordPressPlugin\Hooks;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Scalar\MagicConst;
use PhpParser\Node\Scalar\String_;
use Psalm\Internal\Analyzer\StatementsAnalyzer;
use Psalm\StatementsSource;
use Psalm\Storage\FunctionLikeStorage;
use Psalm\Type\Atomic;
use Psalm\Type\Atomic\TCallable;
use Psalm\Type\Atomic\TClosure;
use Psalm\Type\Atomic\TLiteralString;
use Psalm\Type\Atomic\TNamedObject;
use Psalm\Type\Union;

/**
 * Looks into the callback of add_action/add_filter.
 *
 * @internal
 */
final class HookCallback
{
    /**
     * @param \Closure(Expr): ?Union $get_type
     * @param ?string $self_class the class that "__CLASS__" stands for
     * @return ?FunctionLikeStorage of a string, [ $object, 'method' ] or invokable callback, null if it can't be resolved
     */
    public static function getStorage(Expr $callback, \Closure $get_type, StatementsSource $source, ?string $self_class): ?FunctionLikeStorage
    {
        if ($callback instanceof Array_) {
            if (count($callback->items) !== 2) {
                return null;
            }

            [ $object, $method ] = $callback->items;
            // Psalm infers only "string" for __CLASS__.
            if ($object->value instanceof MagicConst\Class_) {
                $class = $self_class;
            } else {
                $atomic = self::getSingleAtomic($get_type($object->value));
                $class = $atomic instanceof TNamedObject || $atomic instanceof TLiteralString ? $atomic->value : null;
            }

            if ($class === null || ! $method->value instanceof String_) {
                return null;
            }

            $function_id = $class . '::' . $method->value->value;
        } else {
            $atomic = self::getSingleAtomic($get_type($callback));
            $function_id = match (true) {
                // a closure is a TNamedObject too, but its type has the signature.
                $atomic instanceof TClosure => '',
                $atomic instanceof TNamedObject => $atomic->value . '::__invoke',
                // Psalm loads the storage of a built-in function only once it meets a call: the result would depend on
                // the order of the files.
                $atomic instanceof TLiteralString && self::getBuiltInFunction($atomic->value) === null => $atomic->value,
                default => '',
            };
        }

        // taken before narrowing: the method is only public on the interface
        $codebase = $source->getCodebase();
        if ($function_id === '' || ! $source instanceof StatementsAnalyzer) {
            return null;
        }

        try {
            return $codebase->getFunctionLikeStorage($source, $function_id);
        } catch (\UnexpectedValueException $e) {
            return null;
        }
    }

    /**
     * @param ?FunctionLikeStorage $storage from getStorage()
     * @param \Closure(Expr): ?Union $get_type
     * @return ?bool null if the callback can't be resolved
     */
    public static function takesNoParams(Expr $callback, ?FunctionLikeStorage $storage, \Closure $get_type): ?bool
    {
        // Psalm already accepts closures which declare fewer params than they get
        if (
            $callback instanceof Closure
            || $callback instanceof ArrowFunction
            || (($callback instanceof FuncCall || $callback instanceof MethodCall || $callback instanceof StaticCall) && $callback->isFirstClassCallable())
        ) {
            return false;
        }

        $atomic = self::getSingleAtomic($get_type($callback));
        if ($atomic instanceof TClosure) {
            return false;
        }

        if ($atomic instanceof TCallable) {
            return $atomic->params === null ? null : $atomic->params === [];
        }

        // passing arguments to a built-in function which doesn't take them throws an ArgumentCountError
        if ($atomic instanceof TLiteralString && self::getBuiltInFunction($atomic->value) !== null) {
            return false;
        }

        return $storage === null ? null : $storage->params === [];
    }

    /**
     * @param \Closure(Expr): ?Union $get_type
     * @return ?string the name of the callback, if it's a built-in PHP function without params
     */
    public static function getBuiltInWithoutParams(Expr $callback, \Closure $get_type): ?string
    {
        $type = $get_type($callback);
        if (! $type || ! $type->isSingleStringLiteral()) {
            return null;
        }

        $name = $type->getSingleStringLiteral()->value;
        $function = self::getBuiltInFunction($name);

        return $function !== null && $function->getNumberOfParameters() === 0 ? $name : null;
    }

    private static function getBuiltInFunction(string $name): ?\ReflectionFunction
    {
        if (! function_exists($name)) {
            return null;
        }

        $function = new \ReflectionFunction($name);

        return $function->isInternal() ? $function : null;
    }

    private static function getSingleAtomic(?Union $type): ?Atomic
    {
        return $type !== null && count($type->getAtomicTypes()) === 1 ? $type->getSingleAtomic() : null;
    }
}
