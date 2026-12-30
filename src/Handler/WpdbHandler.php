<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\Plugin\EventHandler\AfterClassLikeVisitInterface;
use Psalm\Plugin\EventHandler\AfterMethodCallAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterClassLikeVisitEvent;
use Psalm\Plugin\EventHandler\Event\AfterMethodCallAnalysisEvent;
use Psalm\Type\TaintKind;

/**
 * What stubs can't say about wpdb: a query changes its state and is a sink of SQL, prepare() makes an unpacked array safe.
 *
 * @internal
 */
final class WpdbHandler implements AfterClassLikeVisitInterface, AfterMethodCallAnalysisInterface
{
    private const SQL_METHODS = [ 'query', 'get_results', 'get_row', 'get_var', 'get_col' ];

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

        // Psalm infers the written properties from method bodies, which stubs do not have, so it would keep e.g. a narrowed
        // `last_error` across the next query.
        foreach (array_intersect_key($storage->methods, array_flip(self::QUERY_METHODS)) as $method) {
            $method->this_property_mutations = self::STATE;
        }

        foreach (self::SQL_METHODS as $name) {
            // $query: an annotation in a stub would replace the types of wordpress-stubs
            if (isset($storage->methods[$name]->params[0])) {
                $storage->methods[$name]->params[0]->sinks |= TaintKind::INPUT_SQL;
            }
        }
    }

    #[\Override]
    public static function afterMethodCallAnalysis(AfterMethodCallAnalysisEvent $event): void
    {
        // Psalm gives every item of an unpacked argument to the query, so also the taints of the values, which are safe
        if (
            $event->getDeclaringMethodId() === 'wpdb::prepare'
            && !$event->getExpr()->isFirstClassCallable()
            && ($event->getExpr()->getArgs()[0]->unpack ?? false)
        ) {
            $event->setReturnTypeCandidate($event->getReturnTypeCandidate()?->setParentNodes([]));
        }
    }
}
