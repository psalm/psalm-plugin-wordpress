<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\Issue\UnresolvableInclude;
use Psalm\Plugin\EventHandler\BeforeAddIssueInterface;
use Psalm\Plugin\EventHandler\Event\BeforeAddIssueEvent;

/**
 * Drops the UnresolvableInclude of a literal .php path after a constant or `plugin_dir_path( __FILE__ )`: the directory
 * is known only at runtime. No type of the constant helps, because a known path to a file that is not there is a
 * MissingFile.
 *
 * @internal
 */
final class IncludeHandler implements BeforeAddIssueInterface
{
    private const LITERAL_PATH = <<<'REGEXP'
        ~^(?:include|require)(?:_once)?[\s(]*
        (?:(?:[\w\\:]+|\\?plugin_dir_path\(\s*__FILE__\s*\))\s*\.\s*)+
        ['"]/?(?:[\w-]+[./])*[\w-]+\.php['"][\s)]*$~xi
        REGEXP;

    #[\Override]
    public static function beforeAddIssue(BeforeAddIssueEvent $event): ?bool
    {
        $issue = $event->getIssue();

        return $issue instanceof UnresolvableInclude
            && preg_match(self::LITERAL_PATH, $issue->code_location->getSelectedText()) === 1 ? false : null;
    }
}
