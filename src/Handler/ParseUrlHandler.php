<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\Internal\Provider\ReturnTypeProvider\ParseUrlReturnTypeProvider;
use Psalm\Plugin\EventHandler\Event\FunctionReturnTypeProviderEvent;
use Psalm\Plugin\EventHandler\FunctionReturnTypeProviderInterface;
use Psalm\Type\Atomic\TKeyedArray;
use Psalm\Type\Union;

/**
 * Types `wp_parse_url()` as `parse_url()`: unlike the stub, it follows ignoreInternalFunctionFalseReturn and
 * ignoreInternalFunctionNullReturn.
 *
 * WordPress documents the type only in a docblock, so a check or cast of the whole result or of its parts is as
 * doubtful as with any docblock type. The result of a single component stays sure.
 *
 * @internal
 */
final class ParseUrlHandler implements FunctionReturnTypeProviderInterface
{
    #[\Override]
    public static function getFunctionIds(): array
    {
        return ['wp_parse_url'];
    }

    #[\Override]
    public static function getFunctionReturnType(FunctionReturnTypeProviderEvent $event): Union
    {
        $type = ParseUrlReturnTypeProvider::getFunctionReturnType($event);
        $types = $type->getAtomicTypes();
        $parts = $types['array'] ?? null;
        if (! $parts instanceof TKeyedArray) {
            return $type;
        }

        // Not setFromDocblock(): then Psalm reports InvalidReturnType for a complete if/elseif chain without else.
        $weaken = static fn(Union $union): Union => $union->setProperties(['kind_from_docblock' => true]);
        $types['array'] = $parts->setProperties(array_map($weaken, $parts->properties));

        return $weaken($type->setTypes($types));
    }
}
