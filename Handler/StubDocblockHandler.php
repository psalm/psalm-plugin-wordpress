<?php

namespace PsalmWordPress\Handler;

use Psalm\Issue\InvalidDocblock;
use Psalm\Plugin\EventHandler\BeforeAddIssueInterface;
use Psalm\Plugin\EventHandler\Event\BeforeAddIssueEvent;

/**
 * Drops the InvalidDocblock issues of the third-party stubs the plugin loads: the user can't fix them,
 * and Psalm has no option to add a stub file without reporting them.
 */
final class StubDocblockHandler implements BeforeAddIssueInterface
{
    /**
     * @var array<string, true>
     */
    public static array $stubFiles = [];

    #[\Override]
    public static function beforeAddIssue(BeforeAddIssueEvent $event): ?bool
    {
        $issue = $event->getIssue();

        return $issue instanceof InvalidDocblock && isset(self::$stubFiles[$issue->getFilePath()]) ? false : null;
    }
}
