<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\Issue\UndefinedPropertyAssignment;
use Psalm\Issue\UndefinedThisPropertyAssignment;
use Psalm\Plugin\EventHandler\BeforeAddIssueInterface;
use Psalm\Plugin\EventHandler\Event\BeforeAddIssueEvent;

/**
 * WP_Term and WP_Query have #[AllowDynamicProperties], which Psalm ignores. Only the report is dropped: with a stubbed
 * __set() Psalm would forget the assigned type, and see a method that WordPress does not have.
 *
 * @internal
 */
final class DynamicPropertyHandler implements BeforeAddIssueInterface
{
    #[\Override]
    public static function beforeAddIssue(BeforeAddIssueEvent $event): ?bool
    {
        $issue = $event->getIssue();
        if (! $issue instanceof UndefinedPropertyAssignment && ! $issue instanceof UndefinedThisPropertyAssignment) {
            return null;
        }

        // writing an undeclared static property is fatal, and only the message tells it apart
        if (! str_starts_with($issue->message, 'Instance property ')) {
            return null;
        }

        $class = explode('::$', $issue->property_id, 2)[0];
        $classes = $event->getCodebase()->classlike_storage_provider;
        if (! $classes->has($class)) {
            return null;
        }

        $storage = $classes->get($class);

        // children inherit the attribute; WP_Term is final
        return $storage->name === 'WP_Term' || $storage->name === 'WP_Query' || isset($storage->parent_classes['wp_query'])
            ? false
            : null;
    }
}
