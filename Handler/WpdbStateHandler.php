<?php

namespace PsalmWordPress\Handler;

use Psalm\Plugin\EventHandler\AfterClassLikeVisitInterface;
use Psalm\Plugin\EventHandler\Event\AfterClassLikeVisitEvent;

/**
 * Psalm infers the written properties from method bodies, which stubs do not have, so it would keep e.g. a narrowed
 * `last_error` across the next query.
 */
final class WpdbStateHandler implements AfterClassLikeVisitInterface
{
    private const QUERY_METHODS = [
        'flush', 'query', 'get_results', 'get_row', 'get_var', 'get_col', 'insert', 'replace', 'update', 'delete',
        'get_col_charset', 'get_col_length', 'strip_invalid_text_for_column', '_insert_replace_helper',
    ];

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
    ];

    #[\Override]
    public static function afterClassLikeVisit(AfterClassLikeVisitEvent $event): void
    {
        $storage = $event->getStorage();
        if ($storage->name !== 'wpdb') {
            return;
        }

        foreach (array_intersect_key($storage->methods, array_flip(self::QUERY_METHODS)) as $method) {
            $method->this_property_mutations = self::STATE;
        }
    }
}
