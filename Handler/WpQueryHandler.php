<?php

namespace PsalmWordPress\Handler;

use Psalm\Plugin\EventHandler\AfterClassLikeVisitInterface;
use Psalm\Plugin\EventHandler\Event\AfterClassLikeVisitEvent;

/**
 * WP_Query::$posts is null until a query runs. Correct code reads it directly, or checks it for null: the type
 * keeps null, but Psalm reports no possibly null value.
 */
final class WpQueryHandler implements AfterClassLikeVisitInterface
{
    #[\Override]
    public static function afterClassLikeVisit(AfterClassLikeVisitEvent $event): void
    {
        $storage = $event->getStorage();
        if ($storage->name !== 'WP_Query' || ! isset($storage->properties['posts'])) {
            return;
        }

        $posts = $storage->properties['posts'];
        $posts->type = $posts->type?->setProperties([ 'ignore_nullable_issues' => true ]);
    }
}
