<?php

namespace Psalm\WordPressPlugin\Hooks;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Scalar\String_;
use Psalm\Internal\Analyzer\StatementsAnalyzer;
use Psalm\StatementsSource;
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
     * @return ?bool null if the callback can't be resolved
     */
    public static function takesNoParams(Expr $callback, \Closure $get_type, StatementsSource $source): ?bool
    {
        // Psalm already accepts closures which declare fewer params than they get
        if (
            $callback instanceof Closure
            || $callback instanceof ArrowFunction
            || (($callback instanceof FuncCall || $callback instanceof MethodCall || $callback instanceof StaticCall) && $callback->isFirstClassCallable())
        ) {
            return false;
        }

        if ($callback instanceof Array_ && count($callback->items) === 2) {
            [ $object, $method ] = $callback->items;

            $type = $get_type($object->value);
            if (! $type || count($type->getAtomicTypes()) !== 1 || ! $method->value instanceof String_) {
                return null;
            }

            $atomic = $type->getSingleAtomic();
            if ($atomic instanceof TNamedObject || $atomic instanceof TLiteralString) {
                return self::declaresNoParams($atomic->value . '::' . $method->value->value, $source);
            }

            return null;
        }

        $type = $get_type($callback);
        if (! $type || count($type->getAtomicTypes()) !== 1) {
            return null;
        }

        $atomic = $type->getSingleAtomic();
        if ($atomic instanceof TClosure) {
            return false;
        }

        if ($atomic instanceof TCallable) {
            return $atomic->params === null ? null : $atomic->params === [];
        }

        if ($atomic instanceof TNamedObject) {
            return self::declaresNoParams($atomic->value . '::__invoke', $source);
        }

        if ($atomic instanceof TLiteralString) {
            // passing arguments to a built-in function which doesn't take them throws an ArgumentCountError
            if (self::getBuiltInFunction($atomic->value) !== null) {
                return false;
            }

            return self::declaresNoParams($atomic->value, $source);
        }

        return null;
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

    private static function declaresNoParams(string $function_id, StatementsSource $source): ?bool
    {
        // taken before narrowing: the method is only public on the interface
        $codebase = $source->getCodebase();
        if ($function_id === '' || ! $source instanceof StatementsAnalyzer) {
            return null;
        }

        try {
            return $codebase->getFunctionLikeStorage($source, $function_id)->params === [];
        } catch (\UnexpectedValueException $e) {
            return null;
        }
    }
}
