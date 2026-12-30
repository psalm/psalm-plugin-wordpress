<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\Issue\UnresolvableInclude;
use Psalm\Plugin\EventHandler\BeforeAddIssueInterface;
use Psalm\Plugin\EventHandler\Event\BeforeAddIssueEvent;

/**
 * Drops the UnresolvableInclude of a literal path in the WordPress installation, such as
 * `ABSPATH . 'wp-admin/includes/file.php'` or `WP_PLUGIN_DIR . '/bbpress/bbpress.php'`: the installation is known only at
 * runtime. No type of the constant helps, because a known path to a file that is not there is a MissingFile.
 *
 * @internal
 */
final class CoreIncludeHandler implements BeforeAddIssueInterface
{
    private const INSTALLED_FILE = <<<'REGEXP'
        ~^(?i:(?:include|require)(?:_once)?)[\s(]*
        \\?(?:ABSPATH\s*\.\s*['"]/?|(?:ABSPATH\s*\.\s*\\?WPINC|WP_CONTENT_DIR|WP_PLUGIN_DIR|WPMU_PLUGIN_DIR)\s*\.\s*['"]/)
        (?:[\w-]+[./])*[\w-]+\.(?i:php)['"][\s)]*$~x
        REGEXP;

    #[\Override]
    public static function beforeAddIssue(BeforeAddIssueEvent $event): ?bool
    {
        $issue = $event->getIssue();

        return $issue instanceof UnresolvableInclude
            && preg_match(self::INSTALLED_FILE, $issue->code_location->getSelectedText()) === 1 ? false : null;
    }
}
