<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\Plugin\EventHandler\AfterClassLikeVisitInterface;
use Psalm\Plugin\EventHandler\Event\AfterClassLikeVisitEvent;
use Psalm\Type;

/**
 * The results of WP_Query and WP_Comment_Query are null until a query runs. Correct code reads them directly, or
 * checks them for null: the type keeps null, but Psalm reports no possibly null value. The WordPress 6.9 stubs have no
 * null for the comments, and adding it there would only bring new issues.
 *
 * @internal
 */
final class WpQueryHandler implements AfterClassLikeVisitInterface
{
    #[\Override]
    public static function afterClassLikeVisit(AfterClassLikeVisitEvent $event): void
    {
        $storage = $event->getStorage();
        if ($storage->name === 'WP_Query' && isset($storage->properties['posts'])) {
            $results = $storage->properties['posts'];
            // the WordPress 6.9 stubs do not mention null
            $type = Type::combineUnionTypes($results->type, Type::getNull());
        } elseif ($storage->name === 'WP_Comment_Query' && isset($storage->properties['comments'])) {
            $results = $storage->properties['comments'];
            $type = $results->type;
        } else {
            return;
        }

        $results->type = $type?->setProperties([ 'ignore_nullable_issues' => true ]);
    }
}
