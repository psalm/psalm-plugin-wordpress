<?php

namespace Psalm\WordPressPlugin\Hooks;

use Psalm\Codebase;
use Psalm\Type\Atomic\TNamedObject;
use Psalm\Type\TypeNode;
use Psalm\Type\TypeVisitor;
use Psalm\Type\Union;

/**
 * Whether a type names a class that does not exist.
 *
 * @internal
 */
final class UnknownClassFinder extends TypeVisitor
{
    private bool $found = false;

    private function __construct(private readonly Codebase $codebase) {}

    public static function find(Union $type, Codebase $codebase): bool
    {
        $finder = new self($codebase);
        $finder->traverse($type);

        return $finder->found;
    }

    #[\Override]
    protected function enterNode(TypeNode $type): ?int
    {
        if (
            $type instanceof TNamedObject
            && ! in_array($type->value, [ 'static', 'self', 'parent' ], true)
            && ! $this->codebase->classOrInterfaceOrEnumExists($type->value)
        ) {
            $this->found = true;

            return self::STOP_TRAVERSAL;
        }

        return null;
    }
}
