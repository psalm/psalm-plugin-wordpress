<?php

namespace PsalmWordPress\Handler;

use Psalm\Issue\UnresolvableInclude;
use Psalm\Plugin\EventHandler\BeforeAddIssueInterface;
use Psalm\Plugin\EventHandler\Event\BeforeAddIssueEvent;

/**
 * Drops the UnresolvableInclude of a WordPress core file, such as `ABSPATH . 'wp-admin/includes/file.php'`: the stubs
 * declare what it does. No type of ABSPATH helps, because a known path to a file that is not there is a MissingFile.
 */
final class CoreIncludeHandler implements BeforeAddIssueInterface
{
    private const CORE_INCLUDE = <<<'REGEXP'
        ~^(?:include|require)(?:_once)?[\s(]*
        \\?ABSPATH\s*\.\s*(?:\\?WPINC\s*\.\s*['"]|['"]/?wp-(?:admin|includes))
        /(?:[\w-]+[./])*[\w-]+\.php['"][\s)]*$~xi
        REGEXP;

    #[\Override]
    public static function beforeAddIssue(BeforeAddIssueEvent $event): ?bool
    {
        $issue = $event->getIssue();

        return $issue instanceof UnresolvableInclude
            && preg_match(self::CORE_INCLUDE, $issue->code_location->getSelectedText()) === 1 ? false : null;
    }
}
