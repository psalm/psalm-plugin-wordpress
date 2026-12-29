<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\Plugin\EventHandler\AfterClassLikeVisitInterface;
use Psalm\Plugin\EventHandler\Event\AfterClassLikeVisitEvent;
use Psalm\Type;

/**
 * WP_Query::$posts is null until a query runs. Correct code reads it directly, or checks it for null: the type
 * keeps null, but Psalm reports no possibly null value.
 *
 * @internal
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
        // the WordPress 6.9 stubs do not mention null
        $posts->type = Type::combineUnionTypes($posts->type, Type::getNull())->setProperties([ 'ignore_nullable_issues' => true ]);
    }
}
