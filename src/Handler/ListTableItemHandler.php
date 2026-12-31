<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\Plugin\EventHandler\AfterCodebasePopulatedInterface;
use Psalm\Plugin\EventHandler\Event\AfterCodebasePopulatedEvent;
use Psalm\Type;

/**
 * A WP_List_Table gets the items that its own prepare_items() sets, so a child may name their type. Changed after the
 * population, so an untyped child keeps the inherited `array|object`. The native type too: a native `array $item` stays
 * a MethodSignatureMismatch, as it is fatal in PHP.
 *
 * @internal
 */
final class ListTableItemHandler implements AfterCodebasePopulatedInterface
{
    #[\Override]
    public static function afterCodebasePopulated(AfterCodebasePopulatedEvent $event): void
    {
        $classes = $event->getCodebase()->classlike_storage_provider;
        if (! $classes->has('WP_List_Table')) {
            return;
        }

        $methods = $classes->get('WP_List_Table')->methods;
        foreach ([ 'column_default', 'column_cb' ] as $method) {
            $item = $methods[$method]->params[0] ?? null;
            if ($item !== null) {
                $item->type = $item->signature_type = Type::getMixed();
            }
        }
    }
}
