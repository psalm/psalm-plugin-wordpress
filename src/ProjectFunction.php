<?php

namespace Psalm\WordPressPlugin;

use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name\FullyQualified;
use Psalm\Codebase;
use Psalm\StatementsSource;

/** @internal */
final class ProjectFunction
{
    /**
     * Psalm takes the stub even if the project declares the function, globally or in the namespace of the call.
     */
    public static function isDeclared(string $function_id, FuncCall $call, StatementsSource $source, Codebase $codebase): bool
    {
        $names = [ $function_id ];
        if (! $call->name instanceof FullyQualified) {
            $names[] = $source->getNamespace() . '\\' . $function_id;
        }

        foreach ($names as $name) {
            if ($codebase->functions->isDeclaredInCode($name, $codebase->scanner)) {
                return true;
            }
        }

        return false;
    }
}
