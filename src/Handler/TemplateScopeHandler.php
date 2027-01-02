<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\Issue\InvalidGlobal;
use Psalm\Issue\UndefinedGlobalVariable;
use Psalm\Plugin\EventHandler\BeforeAddIssueInterface;
use Psalm\Plugin\EventHandler\Event\BeforeAddIssueEvent;

/**
 * WordPress includes a template from a function, so its variables and "global" are fine. A handler, because an error level
 * of the config would be the one of PossiblyUndefinedGlobalVariable too.
 *
 * @internal
 */
final class TemplateScopeHandler implements BeforeAddIssueInterface
{
    #[\Override]
    public static function beforeAddIssue(BeforeAddIssueEvent $event): ?bool
    {
        $issue = $event->getIssue();
        if (! $issue instanceof UndefinedGlobalVariable && ! $issue instanceof InvalidGlobal) {
            return null;
        }

        // the user can switch it on again with a handler in psalm.xml
        return isset($event->getCodebase()->config->getIssueHandlers()[ $issue::getIssueType() ]) ? null : false;
    }
}
