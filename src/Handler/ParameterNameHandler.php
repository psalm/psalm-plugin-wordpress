<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\Issue\ParamNameMismatch;
use Psalm\Plugin\EventHandler\BeforeAddIssueInterface;
use Psalm\Plugin\EventHandler\Event\BeforeAddIssueEvent;
use Psalm\WordPressPlugin\PackageDirectory;

/**
 * Drops the issue that a method names its parameters differently than the WordPress method it overrides: WordPress does
 * not support named arguments, so it may rename its parameters, and it calls the method with positional arguments.
 *
 * @internal
 */
final class ParameterNameHandler implements BeforeAddIssueInterface
{
    #[\Override]
    public static function beforeAddIssue(BeforeAddIssueEvent $event): ?bool
    {
        $issue = $event->getIssue();
        $codebase = $event->getCodebase();
        // the user can switch it on again with a handler in psalm.xml
        if (! $issue instanceof ParamNameMismatch || isset($codebase->config->getIssueHandlers()[ $issue::getIssueType() ])) {
            return null;
        }

        // only the message names the class. One with a namespace is mostly of a library that WordPress bundles.
        if (preg_match('/ as defined by (\w+)::/', $issue->message, $matches) !== 1) {
            return null;
        }

        // the location of the class is no help: the stubs of this plugin declare some WordPress classes again
        $stub_file = PackageDirectory::get('php-stubs/wordpress-stubs') . DIRECTORY_SEPARATOR . 'wordpress-stubs.php';
        $files = $codebase->file_storage_provider;

        return $files->has($stub_file) && isset($files->get($stub_file)->classlikes_in_file[ strtolower($matches[1]) ]) ? false : null;
    }
}
