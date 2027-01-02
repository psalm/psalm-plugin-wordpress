<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\Issue\ImplementedParamTypeMismatch;
use Psalm\Issue\MoreSpecificImplementedParamType;
use Psalm\Plugin\EventHandler\BeforeAddIssueInterface;
use Psalm\Plugin\EventHandler\Event\BeforeAddIssueEvent;
use Psalm\Storage\ClassLikeStorage;

/**
 * A WP_List_Table gets the items that its own prepare_items() sets, so a child may document their type. A native type
 * stays reported: adding one to an untyped parameter is fatal in PHP.
 *
 * @internal
 */
final class ListTableItemHandler implements BeforeAddIssueInterface
{
    #[\Override]
    public static function beforeAddIssue(BeforeAddIssueEvent $event): ?bool
    {
        $issue = $event->getIssue();
        if (! $issue instanceof MoreSpecificImplementedParamType && ! $issue instanceof ImplementedParamTypeMismatch) {
            return null;
        }

        // the issue names the methods only in its message, the overriding one first. A trait is no list table, but the
        // class using it is one if the overridden method belongs to one
        if (! preg_match('/^Argument 1 of ([^: ]+)::([^: ]+) .* as defined by ([^: ]+)::([^: ]+)$/s', $issue->message, $matches)) {
            return null;
        }

        $classes = $event->getCodebase()->classlike_storage_provider;
        if (! $classes->has($matches[1]) || ! $classes->has($matches[3])) {
            return null;
        }

        $class = $classes->get($matches[1]);
        if (! self::isColumn($class, $matches[2]) && ! self::isColumn($classes->get($matches[3]), $matches[4])) {
            return null;
        }

        $item = $class->methods[strtolower($matches[2])]->params[0] ?? null;

        return $item !== null && ($item->signature_type?->isMixed() ?? true) ? false : null;
    }

    private static function isColumn(ClassLikeStorage $class, string $method): bool
    {
        return in_array(strtolower($method), ['column_default', 'column_cb'], true)
            && ($class->name === 'WP_List_Table' || isset($class->parent_classes['wp_list_table']));
    }
}
