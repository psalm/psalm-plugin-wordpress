<?php

namespace PsalmWordPress\Handler;

use Psalm\Plugin\EventHandler\AfterClassLikeVisitInterface;
use Psalm\Plugin\EventHandler\Event\AfterClassLikeVisitEvent;

final class WpdbStateHandler implements AfterClassLikeVisitInterface
{
    private const QUERY_METHODS = [ 'flush', 'query', 'get_results', 'get_row', 'get_var', 'get_col', 'insert', 'replace', 'update', 'delete' ];

    #[\Override]
    public static function afterClassLikeVisit(AfterClassLikeVisitEvent $event): void
    {
        $storage = $event->getStorage();
        if ($storage->name !== 'wpdb') {
            return;
        }

        foreach (self::QUERY_METHODS as $name) {
            // Psalm infers the written properties from method bodies, which stubs do not have, so it would keep
            // e.g. a narrowed `last_error` across the next query.
            if (isset($storage->methods[$name])) {
                $storage->methods[$name]->this_property_mutations ??= [
                    'last_error' => true,
                    'last_query' => true,
                    'last_result' => true,
                    'num_rows' => true,
                    'rows_affected' => true,
                    'insert_id' => true,
                    'num_queries' => true,
                    'queries' => true,
                ];
            }
        }
    }
}
