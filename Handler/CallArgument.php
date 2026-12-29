<?php

namespace Psalm\WordPressPlugin\Handler;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;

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
}
