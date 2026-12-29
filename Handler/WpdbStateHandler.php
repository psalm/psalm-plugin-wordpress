<?php

namespace PsalmWordPress\Handler;

use Psalm\Plugin\EventHandler\AfterClassLikeVisitInterface;
use Psalm\Plugin\EventHandler\Event\AfterClassLikeVisitEvent;

/**
 * A method of wpdb may run a query. Psalm infers the written properties from method bodies, which stubs do not have,
 * so it would keep e.g. a narrowed `last_error` across the next query.
 */
final class WpdbStateHandler implements AfterClassLikeVisitInterface
{
    // false: the property holds new items, but is not null again
    private const STATE = [
        'last_error' => true,
        'last_query' => true,
        'last_result' => false,
        'num_rows' => true,
        'rows_affected' => true,
        'insert_id' => true,
        'num_queries' => true,
        'queries' => true,
        'ready' => true,
        'show_errors' => true,
        'suppress_errors' => true,
    ];

    #[\Override]
    public static function afterClassLikeVisit(AfterClassLikeVisitEvent $event): void
    {
        $storage = $event->getStorage();
        if ($storage->name !== 'wpdb') {
            return;
        }

        foreach ($storage->methods as $method) {
            $method->this_property_mutations = self::STATE;
        }
    }
}
