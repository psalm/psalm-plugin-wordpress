<?php

declare(strict_types=1);

namespace PsalmWordPress\Handler;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use Psalm\CodeLocation;
use Psalm\Plugin\EventHandler\AfterEveryFunctionCallAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterEveryFunctionCallAnalysisEvent;
use Psalm\Plugin\EventHandler\Event\FunctionReturnTypeProviderEvent;
use Psalm\Plugin\EventHandler\FunctionReturnTypeProviderInterface;
use Psalm\Type;
use Psalm\Type\Atomic\TCallable;
use Psalm\Type\Atomic\TClosure;
use Psalm\Type\Atomic\TKeyedArray;
use Psalm\Type\Atomic\TLiteralString;
use Psalm\Type\Atomic\TNamedObject;
use Psalm\Type\TaintKind;
use Psalm\Type\Union;

/**
 * WordPress calls the callback of add_shortcode() with what an author wrote in the shortcode, and prints what it returns.
 */
final class ShortcodeTaint implements AfterEveryFunctionCallAnalysisInterface, FunctionReturnTypeProviderInterface
{
    private const PRINTED = TaintKind::INPUT_HTML | TaintKind::INPUT_HAS_QUOTES;

    #[\Override]
    public static function getFunctionIds(): array
    {
        return ['shortcode_atts'];
    }

    /**
     * extract() only sets the variables of known keys, so give the result those of $pairs. A filter may add others.
     */
    #[\Override]
    public static function getFunctionReturnType(FunctionReturnTypeProviderEvent $event): ?Union
    {
        $pairs = self::getArg($event->getCallArgs(), 0, 'pairs');
        $type = $pairs === null ? null : $event->getStatementsSource()->getNodeTypeProvider()->getType($pairs);
        $array = $type?->isSingleAtomic() ? $type->getSingleAtomic() : null;
        if (!$array instanceof TKeyedArray) {
            return null;
        }

        return new Union([
            TKeyedArray::make(
                array_map(
                    static fn(Union $pair): Union => Type::getMixed()->setPossiblyUndefined($pair->possibly_undefined),
                    $array->properties,
                ),
                null,
                [Type::getArrayKey(), Type::getMixed()],
            ),
        ]);
    }

    #[\Override]
    public static function afterEveryFunctionCallAnalysis(AfterEveryFunctionCallAnalysisEvent $event): void
    {
        if (strtolower($event->getFunctionId()) !== 'add_shortcode' || $event->getExpr()->isFirstClassCallable()) {
            return;
        }

        $source = $event->getStatementsSource();
        $codebase = $event->getCodebase();
        $callback = self::getArg($event->getExpr()->getArgs(), 1, 'callback');
        if ($callback === null || !$codebase->tracksTaintFlow($source)) {
            return;
        }

        $location = new CodeLocation($source, $callback);
        $functions = $callback instanceof Closure || $callback instanceof ArrowFunction
            ? [$callback]
            : self::getCallbackIds($source->getNodeTypeProvider()->getType($callback));

        $input = $codebase->getInputTaints();
        $params = [
            'attributes' => $input,
            // the content is HTML of the post, which WordPress filtered if its author can't write any
            'content' => $input & ~self::PRINTED,
        ];

        foreach ($functions as $function) {
            $offset = 0;
            foreach ($params as $label => $taints) {
                $param = $codebase->getTaintArgumentNode($source, $function, $offset++, $location);
                if ($param === null) {
                    continue;
                }

                $value = $codebase->addTaintSource(Type::getString(), 'shortcode ' . $label, $location, $taints);
                foreach ($value->parent_nodes as $node) {
                    $codebase->addTaintPath($source, $node, $param, 'arg');
                }
            }

            $output = $codebase->getTaintReturnNode($source, $function, $location);
            $sink = $codebase->addTaintSink('shortcode output', $location, self::PRINTED);
            if ($output !== null && $sink !== null) {
                $codebase->addTaintPath($source, $output, $sink);
            }
        }
    }

    /**
     * The argument passed to a parameter, null if it isn't there or an unpacked argument hides it.
     *
     * @param array<Arg> $args
     */
    private static function getArg(array $args, int $position, string $name): ?Expr
    {
        foreach ($args as $i => $arg) {
            if ($arg->unpack) {
                return null;
            }

            if ($arg->name === null ? $i === $position : $arg->name->name === $name) {
                return $arg->value;
            }
        }

        return null;
    }

    /**
     * @return array<string> ids of the functions and methods a callable of this type may call
     */
    private static function getCallbackIds(?Union $type): array
    {
        $ids = [];
        foreach ($type?->getAtomicTypes() ?? [] as $atomic) {
            $ids[] = match (true) {
                $atomic instanceof TClosure, $atomic instanceof TCallable => $atomic->callable_id,
                $atomic instanceof TLiteralString => $atomic->value,
                $atomic instanceof TNamedObject => $atomic->value . '::__invoke',
                $atomic instanceof TKeyedArray => self::getMethodId($atomic),
                default => null,
            };
        }

        return array_filter($ids, is_string(...));
    }

    /**
     * Of a callable like [$this, 'method'] or [Foo::class, 'method'].
     */
    private static function getMethodId(TKeyedArray $callable): ?string
    {
        [$object, $method] = [$callable->properties[0] ?? null, $callable->properties[1] ?? null];
        if (
            count($callable->properties) !== 2
            || $callable->fallback_params !== null
            || !$object?->isSingleAtomic()
            || !$method?->isSingleStringLiteral()
        ) {
            return null;
        }

        $class = $object->getSingleAtomic();

        return $class instanceof TNamedObject || $class instanceof TLiteralString
            ? $class->value . '::' . $method->getSingleStringLiteral()->value
            : null;
    }
}
