<?php

namespace Psalm\WordPressPlugin\Hooks;

use Psalm\Type\Union;

/**
 * What is known about a hook from all its declarations.
 *
 * @internal
 */
final readonly class Hook
{
    /**
     * @param ?HookKind $kind null if only a "_deprecated_hook" function names the hook
     * @param list<Union> $types the types of the arguments that are known
     * @param ?int<0, max> $minimumInvokeArgs null if some invocation may pass anything
     * @param bool $passesReferences whether a callback can take some argument by reference
     * @param bool $passesNothing whether WP-Cron or Action Scheduler run it without any argument
     */
    public function __construct(
        public ?HookKind $kind,
        public array $types = [],
        public bool $isDeprecated = false,
        public ?int $minimumInvokeArgs = null,
        public bool $passesReferences = false,
        public bool $passesNothing = false,
    ) {}
}
