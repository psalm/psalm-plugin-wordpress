<?php

namespace PsalmWordPress\Handler;

use PhpParser\Node\Expr;
use PhpParser\NodeTraverser;
use Psalm\Aliases;
use Psalm\Codebase;
use Psalm\Internal\Analyzer\Statements\Expression\Fetch\ConstFetchAnalyzer;
use Psalm\Internal\Analyzer\Statements\Expression\SimpleTypeInferer;
use Psalm\Internal\Provider\NodeDataProvider;
use Psalm\Plugin\EventHandler\AfterCodebasePopulatedInterface;
use Psalm\Plugin\EventHandler\Event\AfterCodebasePopulatedEvent;
use Psalm\Type\Atomic\TGlobalConstant;
use PsalmWordPress\Hooks\HookDeclarationVisitor;
use PsalmWordPress\Plugin;

/**
 * Registers the hooks the project declares before the analysis workers are forked: the result must not depend on the
 * order of the files or on the number of threads.
 */
final class HookCollector implements AfterCodebasePopulatedInterface
{
    // names of the functions HookDeclarationVisitor reads: a file without any of them is not worth parsing
    private const DECLARATION_PATTERN = '/do_action|apply_filters|_deprecated_hook|wp_schedule_|as_schedule_|as_enqueue_/';

    #[\Override]
    public static function afterCodebasePopulated(AfterCodebasePopulatedEvent $event): void
    {
        $codebase = $event->getCodebase();
        foreach (self::getFiles($codebase) as $file_path) {
            $visitor = new HookDeclarationVisitor($codebase);
            try {
                if (preg_match(self::DECLARATION_PATTERN, $codebase->getFileContents($file_path)) !== 1) {
                    continue;
                }

                $traverser = new NodeTraverser();
                $traverser->addVisitor($visitor);
                $traverser->traverse($codebase->getStatementsForFile($file_path));
            } catch (\Exception $e) {
                // best effort, e.g. the file is gone: register the hooks found before the failure.
            }

            foreach ($visitor->hooks as $hook) {
                Plugin::registerHook($hook['name'], $hook['types'], $hook['hook_type'], $hook['deprecated'], $hook['has_unknown_args']);
            }

            Plugin::$guesses += $visitor->guesses;
        }
    }

    /**
     * The literal a hook name stands for without knowing any variable: all the collector can read.
     */
    public static function getLiteralHookName(Codebase $codebase, Expr $name, ?string $namespace, ?string $self_class): ?string
    {
        // names are resolved by the parser already, the imports are not needed
        if ($name instanceof Expr\ConstFetch) {
            /** @var ?string $resolved null if it can be a constant of the namespace or a global one */
            $resolved = $name->name->getAttribute('resolvedName');
            /** @var string $const_name */
            $const_name = $resolved ?? $name->name->getAttribute('namespacedName');
            $types = ConstFetchAnalyzer::getTypesOfGlobalConstant($codebase, new TGlobalConstant($const_name, $resolved === null ? $name->name->toString() : null));
            $type = count($types) === 1 ? reset($types) : null;
        } else {
            $type = SimpleTypeInferer::infer($codebase, new NodeDataProvider(), $name, new Aliases($namespace), null, null, $self_class);
        }

        return $type !== null && $type->isSingleStringLiteral() ? $type->getSingleStringLiteral()->value : null;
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
        // registerHook() merges the types in the order of the calls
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
