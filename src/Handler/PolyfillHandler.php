<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\Issue\UndefinedFunction;
use Psalm\Plugin\EventHandler\BeforeAddIssueInterface;
use Psalm\Plugin\EventHandler\Event\BeforeAddIssueEvent;

/**
 * Drops the issue that a function is newer than the PHP version of the project, if WordPress defines the function
 * for older versions.
 *
 * @internal
 */
final class PolyfillHandler implements BeforeAddIssueInterface
{
    /**
     * The functions of wp-includes/compat.php that exist in every supported WordPress version. If the PHP version that
     * runs Psalm does not have the function, the issue has the namespace of the call. Only those newer than PHP 8.2,
     * the oldest one that runs the plugin, can be missing: the others with a namespace are other functions.
     */
    private const FUNCTIONS = '/^((.+\\\\)?array_(all|any|find|find_key|first|last)|array_(is_list|key_first|key_last)|is_countable|str_(contains|ends_with|starts_with))$/';

    #[\Override]
    public static function beforeAddIssue(BeforeAddIssueEvent $event): ?bool
    {
        $issue = $event->getIssue();

        return $issue instanceof UndefinedFunction && preg_match(self::FUNCTIONS, $issue->function_id) === 1 ? false : null;
    }
}
