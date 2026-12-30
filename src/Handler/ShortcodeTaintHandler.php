<?php

declare(strict_types=1);

namespace Psalm\WordPressPlugin\Handler;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use Psalm\CodeLocation;
use Psalm\Plugin\EventHandler\AfterEveryFunctionCallAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterEveryFunctionCallAnalysisEvent;
use Psalm\Plugin\EventHandler\Event\FunctionParamsProviderEvent;
use Psalm\Plugin\EventHandler\Event\FunctionReturnTypeProviderEvent;
use Psalm\Plugin\EventHandler\FunctionParamsProviderInterface;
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
 *
 * @internal
 */
final class ShortcodeTaintHandler implements AfterEveryFunctionCallAnalysisInterface, FunctionParamsProviderInterface, FunctionReturnTypeProviderInterface
{
    private const EXTRACTED = 'psalm-wordpress-extracted';
    private const PRINTED = TaintKind::INPUT_HTML | TaintKind::INPUT_HAS_QUOTES;

    #[\Override]
    public static function getFunctionIds(): array
    {
        return ['shortcode_atts', 'extract'];
    }

    /**
     * Psalm asks for the params of a function before it analyses the arguments.
     */
    #[\Override]
    public static function getFunctionParams(FunctionParamsProviderEvent $event): ?array
    {
        if ($event->getFunctionId() === 'extract') {
            ($event->getCallArgs()[0] ?? null)?->value->setAttribute(self::EXTRACTED, true);
        }

        return null;
    }

    /**
     * The result has the keys of $pairs, unless the filter of a named shortcode changes them. extract() needs them
     * anyway, because it only sets the variables of known keys.
     */
    #[\Override]
    public static function getFunctionReturnType(FunctionReturnTypeProviderEvent $event): ?Union
    {
        $args = $event->getFunctionId() === 'shortcode_atts' ? self::getValues($event->getCallArgs()) : [];
        $isFiltered = count($args) > 2;
        if ($args === [] || $isFiltered && !$event->getStmt()->getAttribute(self::EXTRACTED)) {
            return null;
        }

        $type = $event->getStatementsSource()->getNodeTypeProvider()->getType($args[0]);
        $array = $type?->isSingleAtomic() ? $type->getSingleAtomic() : null;
        if (!$array instanceof TKeyedArray || $array->fallback_params !== null) {
            return null;
        }

        return new Union([
            TKeyedArray::make(
                array_map(
                    static fn(Union $pair): Union => Type::getMixed()->setPossiblyUndefined($pair->possibly_undefined),
                    $array->properties,
                ),
                null,
                $isFiltered ? [Type::getArrayKey(), Type::getMixed()] : null,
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
        $callback = self::getValues($event->getExpr()->getArgs())[1] ?? null;
        if ($callback === null || !$codebase->tracksTaintFlow($source)) {
            return;
        }

        $location = new CodeLocation($source, $callback);
        $functions = self::getCallbackIds($source->getNodeTypeProvider()->getType($callback));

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
     * The arguments by position, none if a named or an unpacked one hides the positions.
     *
     * @param array<Arg> $args
     * @return array<Expr>
     */
    private static function getValues(array $args): array
    {
        $isPositional = static fn(Arg $arg): bool => !$arg->unpack && $arg->name === null;

        return count(array_filter($args, $isPositional)) === count($args) ? array_column($args, 'value') : [];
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
