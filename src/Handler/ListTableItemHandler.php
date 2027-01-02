<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\Issue\ImplementedParamTypeMismatch;
use Psalm\Issue\MoreSpecificImplementedParamType;
use Psalm\Plugin\EventHandler\BeforeAddIssueInterface;
use Psalm\Plugin\EventHandler\Event\BeforeAddIssueEvent;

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

        // the issue names the class and the method only in its message
        if (! preg_match('/^Argument 1 of ([^: ]+)::(column_default|column_cb) /i', $issue->message, $matches)) {
            return null;
        }

        $classes = $event->getCodebase()->classlike_storage_provider;
        if (! $classes->has($matches[1])) {
            return null;
        }

        $storage = $classes->get($matches[1]);
        $item = $storage->methods[strtolower($matches[2])]->params[0] ?? null;

        return $item !== null && isset($storage->parent_classes['wp_list_table']) && ($item->signature_type?->isMixed() ?? true)
            ? false
            : null;
    }
}
