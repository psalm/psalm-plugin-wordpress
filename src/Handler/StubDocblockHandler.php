<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\Issue\InvalidDocblock;
use Psalm\Issue\MissingDocblockType;
use Psalm\Issue\PossiblyInvalidDocblockTag;
use Psalm\Plugin\EventHandler\BeforeAddIssueInterface;
use Psalm\Plugin\EventHandler\Event\BeforeAddIssueEvent;

/**
 * Drops the issues about malformed docblocks (InvalidDocblock, MissingDocblockType, PossiblyInvalidDocblockTag)
 * of the third-party stubs the plugin loads: the user can't fix them, and Psalm has no option to add a stub file
 * without reporting them.
 *
 * @internal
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

        $is_docblock_issue = $issue instanceof InvalidDocblock
            || $issue instanceof MissingDocblockType
            || $issue instanceof PossiblyInvalidDocblockTag;

        return $is_docblock_issue && isset(self::$stubFiles[$issue->getFilePath()]) ? false : null;
    }
}
