<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\Internal\Provider\ReturnTypeProvider\ParseUrlReturnTypeProvider;
use Psalm\Plugin\EventHandler\Event\FunctionReturnTypeProviderEvent;
use Psalm\Plugin\EventHandler\FunctionReturnTypeProviderInterface;
use Psalm\Type\Union;

/**
 * Types `wp_parse_url()` as `parse_url()`: unlike the stub, it follows ignoreInternalFunctionFalseReturn and
 * ignoreInternalFunctionNullReturn.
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
    public static function getFunctionReturnType(FunctionReturnTypeProviderEvent $event): ?Union
    {
        return ParseUrlReturnTypeProvider::getFunctionReturnType($event);
    }
}
