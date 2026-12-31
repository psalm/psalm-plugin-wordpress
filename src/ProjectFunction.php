<?php

namespace Psalm\WordPressPlugin;

use Psalm\Codebase;
use Psalm\StatementsSource;

/** @internal */
final class ProjectFunction
{
    /**
     * Psalm takes the stub even if the project declares the function, globally or in the namespace of the call.
     */
    public static function isDeclared(string $function_id, StatementsSource $source, Codebase $codebase): bool
    {
        foreach ([ $function_id, $source->getNamespace() . '\\' . $function_id ] as $name) {
            if ($codebase->functions->isDeclaredInCode($name, $codebase->scanner)) {
                return true;
            }
        }

        return false;
    }
}
