<?php

namespace Psalm\WordPressPlugin;

use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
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

    /**
     * The function that a call by name runs: the one of the namespace if the project declares it, or else the global one.
     * For code that is not analyzed yet.
     */
    public static function getCalledName(Name $name, Codebase $codebase): string
    {
        /** @var ?string $resolved_name null for a name without a namespace in a namespace */
        $resolved_name = $name->getAttribute('resolvedName');
        if ($resolved_name === null) {
            /** @var string $namespaced_name */
            $namespaced_name = $name->getAttribute('namespacedName');
            $resolved_name = $codebase->functions->isDeclaredInCode($namespaced_name, $codebase->scanner) ? $namespaced_name : $name->toString();
        }

        return strtolower($resolved_name);
    }
}
