<?php

namespace Psalm\WordPressPlugin\Hooks;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Scalar\MagicConst;
use PhpParser\Node\Scalar\String_;
use Psalm\Context;
use Psalm\Internal\Analyzer\StatementsAnalyzer;
use Psalm\StatementsSource;
use Psalm\Storage\FunctionLikeStorage;
use Psalm\Type;
use Psalm\Type\Atomic\TClosure;
use Psalm\Type\Atomic\TLiteralString;
use Psalm\Type\Atomic\TNamedObject;

/**
 * Looks into the callback of add_action/add_filter.
 *
 * @internal
 */
final class HookCallback
{
    /**
     * Not for a built-in function: Psalm loads its storage only once it meets a call, so the result would depend on the
     * order of the files.
     *
     * @return ?FunctionLikeStorage of a string, [ $object, 'method' ] or invokable callback, null if it can't be resolved
     */
    public static function getStorage(Expr $callback, ?Context $context, StatementsSource $source): ?FunctionLikeStorage
    {
        $method = null;
        if ($callback instanceof Array_ && count($callback->items) === 2 && $callback->items[1]->value instanceof String_) {
            $method = '::' . $callback->items[1]->value->value;
            $callback = $callback->items[0]->value;
        }

        // Psalm infers only "string" for __CLASS__.
        $type = $callback instanceof MagicConst\Class_ && $context?->self !== null
            ? Type::getLiteralClassString($context->self)
            : CallArgument::getType($callback, $context, $source);
        $atomic = $type?->isSingleAtomic() ? $type->getSingleAtomic() : null;
        $function_id = match (true) {
            // a closure is a TNamedObject too, but its type has the signature.
            $atomic instanceof TClosure => '',
            $atomic instanceof TNamedObject => $atomic->value . ($method ?? '::__invoke'),
            $atomic instanceof TLiteralString => $atomic->value . ($method ?? ''),
            default => '',
        };

        // in a trait, Psalm infers the trait for "self", but it is the class that uses it, with methods of its own.
        $self = $source->getFQCLN() . '::';
        if ($context?->self !== null && str_starts_with($function_id, $self)) {
            $function_id = $context->self . '::' . substr($function_id, strlen($self));
        }

        if ($function_id === '' || ! $source instanceof StatementsAnalyzer) {
            return null;
        }

        try {
            return $source->getCodebase()->getFunctionLikeStorage($source, $function_id);
        } catch (\UnexpectedValueException) {
            return null;
        }
    }

    /**
     * A built-in function throws on arguments that it does not declare, other than a user function.
     */
    public static function getBuiltIn(Expr $callback, ?Context $context, StatementsSource $source): ?\ReflectionFunction
    {
        $type = CallArgument::getType($callback, $context, $source);
        if (! $type?->isSingleStringLiteral() || ! function_exists($type->getSingleStringLiteral()->value)) {
            return null;
        }

        $function = new \ReflectionFunction($type->getSingleStringLiteral()->value);

        return $function->isInternal() ? $function : null;
    }
}
