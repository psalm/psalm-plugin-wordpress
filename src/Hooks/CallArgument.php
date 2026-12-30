<?php

namespace Psalm\WordPressPlugin\Hooks;

use PhpParser;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\PreDec;
use PhpParser\Node\Expr\PreInc;
use Psalm\Context;
use Psalm\Internal\Analyzer\Statements\Expression\ExpressionIdentifier;
use Psalm\Internal\Analyzer\Statements\Expression\Fetch\ConstFetchAnalyzer;
use Psalm\Internal\Analyzer\Statements\Expression\SimpleTypeInferer;
use Psalm\Internal\Analyzer\StatementsAnalyzer;
use Psalm\StatementsSource;
use Psalm\Type;
use Psalm\Type\Union;

/**
 * An argument of a call.
 *
 * @internal
 */
final class CallArgument
{
    /**
     * @param array<Node> $args with the placeholders of a first-class callable
     * @return ?Expr null if the argument is not passed, or may be in an unpacked array
     */
    public static function find(array $args, int $position, string $name): ?Expr
    {
        foreach ($args as $i => $arg) {
            if ($arg instanceof Arg && ! $arg->unpack && ($arg->name === null ? $i === $position : $arg->name->name === $name)) {
                return $arg->value;
            }
        }

        return null;
    }

    /**
     * The type of an argument that Psalm did not analyze yet, as in a params provider.
     */
    public static function getType(Expr $parser_param, ?Context $context, StatementsSource $statements_source): ?Union
    {
        // the context has the value before the assignment.
        if ($parser_param instanceof Assign || $parser_param instanceof AssignRef || $parser_param instanceof AssignOp || $parser_param instanceof PreInc || $parser_param instanceof PreDec) {
            return null;
        }

        // Psalm infers only "string". In a trait it is the class that uses it.
        if ($parser_param instanceof PhpParser\Node\Scalar\MagicConst\Class_ && $context?->self !== null) {
            return Type::getLiteralClassString($context->self);
        }

        if ($statements_source instanceof StatementsAnalyzer) {
            $mode_type = SimpleTypeInferer::infer(
                $statements_source->getCodebase(),
                $statements_source->node_data,
                $parser_param,
                $statements_source->getAliases(),
                $statements_source,
                null,
                $statements_source->getFQCLN(),
            );

            if (! $mode_type && $parser_param instanceof PhpParser\Node\Expr\ConstFetch) {
                $mode_type = ConstFetchAnalyzer::getFetchedConstType($statements_source, $parser_param, $context);
            }

            if ($mode_type) {
                return $mode_type;
            }
        }

        $extended_var_id = ExpressionIdentifier::getExtendedVarId(
            $parser_param,
            null,
            $statements_source,
        );

        if ($extended_var_id === null) {
            return null;
        }

        // if it's set return the type of the variable, otherwise set it to null (mixed via fallback).
        return $context?->vars_in_scope[ $extended_var_id ] ?? null;
    }
}
