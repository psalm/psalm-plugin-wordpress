<?php

namespace Psalm\WordPressPlugin\Hooks;

/**
 * A function, method or closure of the project, found by its place in the code.
 *
 * @internal
 *
 * @psalm-immutable
 */
final class ProjectFunction
{
    /**
     * @param string $name with the namespace of a function, empty for a closure
     * @param ?string $self the class that `self` stands for, null if it is not known
     * @param ?string $static the class of `$this`
     */
    public function __construct(
        public readonly string $file,
        public readonly int $position,
        public readonly string $name,
        public readonly ?string $self,
        public readonly ?string $static,
    ) {}

    public function getKey(): string
    {
        return $this->file . ':' . $this->position;
    }
}
