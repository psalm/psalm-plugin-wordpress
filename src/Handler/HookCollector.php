<?php

namespace Psalm\WordPressPlugin\Handler;

use PhpParser\NodeTraverser;
use Psalm\Codebase;
use Psalm\Plugin\EventHandler\AfterCodebasePopulatedInterface;
use Psalm\Plugin\EventHandler\Event\AfterCodebasePopulatedEvent;
use Psalm\WordPressPlugin\Hooks\HookDeclarationVisitor;
use Psalm\WordPressPlugin\Hooks\HookRegistry;

/**
 * Registers the hooks the project declares before the analysis workers are forked: the result must not depend on the
 * order of the files or on the number of threads.
 *
 * @internal
 */
final class HookCollector implements AfterCodebasePopulatedInterface
{
    // names of the functions HookDeclarationVisitor reads: a file without any of them is not worth parsing
    private const DECLARATION_PATTERN = '/do_action|apply_filters|_deprecated_hook|wp_schedule_|as_schedule_|as_enqueue_/';

    /** Whether a file with only add_action() is worth it too, as NonceCheckHandler is on. */
    public static bool $readsCallbacks = false;

    #[\Override]
    public static function afterCodebasePopulated(AfterCodebasePopulatedEvent $event): void
    {
        $codebase = $event->getCodebase();
        foreach (self::getFiles($codebase) as $file_path) {
            try {
                $contents = $codebase->getFileContents($file_path);
                if (preg_match(self::DECLARATION_PATTERN, $contents) !== 1 && (! self::$readsCallbacks || preg_match('/add_(action|filter)/i', $contents) !== 1)) {
                    continue;
                }

                $traverser = new NodeTraverser();
                $traverser->addVisitor(new HookDeclarationVisitor($codebase, $file_path));
                $traverser->traverse($codebase->getStatementsForFile($file_path));
            } catch (\Exception $e) {
                // best effort, e.g. the file is gone: the hooks found before the failure stay registered.
            }
        }

        HookRegistry::indexNames();
    }

    /**
     * The project files, even those this run does not scan ("psalm path/to/file.php"), and the other files it reads
     * in full: a path on the command line can be outside of the project.
     *
     * @return list<string>
     */
    private static function getFiles(Codebase $codebase): array
    {
        $config = $codebase->config;

        $files = $config->getProjectFiles();
        foreach ($config->getProjectDirectories() as $directory) {
            array_push($files, ...$codebase->file_provider->getFilesInDir($directory, $config->getFileExtensions(), $config->isInProjectDirs(...)));
        }

        foreach ($codebase->scanner->getScannedFiles() as $file_path => $is_deep_scanned) {
            // a required file is scanned in full too, but a dependency declares no hooks of the project
            if ($is_deep_scanned && ($config->isInProjectDirs($file_path) || ! self::isExcluded($codebase, $file_path))) {
                $files[] = $file_path;
            }
        }

        $files = array_filter(array_unique($files), static fn(string $file_path): bool => ! $codebase->scanner->isStubFile($file_path));
        // the registry merges the types in the order of the calls
        sort($files);

        return $files;
    }

    private static function isExcluded(Codebase $codebase, string $file_path): bool
    {
        $config = $codebase->config;

        return $config->mustBeIgnored($file_path)
            || str_contains(DIRECTORY_SEPARATOR . $config->shortenFileName($file_path), DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR);
    }
}
