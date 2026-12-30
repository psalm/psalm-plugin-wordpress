<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\CodeLocation;
use Psalm\IssueBuffer;
use Psalm\Plugin\EventHandler\AfterCodebasePopulatedInterface;
use Psalm\Plugin\EventHandler\AfterEveryFunctionCallAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterCodebasePopulatedEvent;
use Psalm\Plugin\EventHandler\Event\AfterEveryFunctionCallAnalysisEvent;
use Psalm\WordPressPlugin\Issue\PrivateWordPressFunction;
use Psalm\WordPressPlugin\PackageDirectory;

/**
 * Reports calls of the functions that WordPress marks with `@access private`.
 *
 * @internal
 */
final class PrivateFunctionHandler implements AfterCodebasePopulatedInterface, AfterEveryFunctionCallAnalysisInterface
{
    /** @var array<lowercase-string, true> */
    private static array $functions = [];

    #[\Override]
    public static function afterCodebasePopulated(AfterCodebasePopulatedEvent $event): void
    {
        // Psalm drops the tag, and does not parse stubs that are in its cache: read the text
        $stubs = $event->getCodebase()->getFileContents(PackageDirectory::get('php-stubs/wordpress-stubs') . '/wordpress-stubs.php');

        // functions are indented by 4 spaces, methods deeper
        preg_match_all('~\* @access private\b(?>.*?\*/)\n {4}function (\w+)~s', $stubs, $matches);
        self::$functions = array_fill_keys(array_map(strtolower(...), $matches[1]), true);

        // plugins use it on purpose: WordPress 5.4 removed the tag from the other deprecation helpers
        unset(self::$functions['_deprecated_hook']);
    }

    #[\Override]
    public static function afterEveryFunctionCallAnalysis(AfterEveryFunctionCallAnalysisEvent $event): void
    {
        $function_id = $event->getFunctionId();
        if (! isset(self::$functions[strtolower($function_id)])) {
            return;
        }

        $codebase = $event->getCodebase();
        $source = $event->getStatementsSource();
        // Psalm takes the stub even if the project declares the function, globally or in the namespace of the call
        foreach ([ $function_id, $source->getNamespace() . '\\' . $function_id ] as $name) {
            if ($codebase->functions->isDeclaredInCode($name, $codebase->scanner)) {
                return;
            }
        }

        IssueBuffer::accepts(
            new PrivateWordPressFunction(
                'The function ' . $function_id . '() is private to WordPress and may change without notice',
                new CodeLocation($source, $event->getExpr()),
            ),
            $source->getSuppressedIssues(),
        );
    }
}
