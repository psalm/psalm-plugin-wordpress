<?php

namespace Psalm\WordPressPlugin\Handler;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use Psalm\Aliases;
use Psalm\Codebase;
use Psalm\Config;
use Psalm\Internal\Analyzer\ProjectAnalyzer;
use Psalm\Internal\Analyzer\Statements\Expression\Fetch\ConstFetchAnalyzer;
use Psalm\Internal\Analyzer\Statements\Expression\IncludeAnalyzer;
use Psalm\Internal\ErrorHandler;
use Psalm\Internal\Provider\NodeDataProvider;
use Psalm\Plugin\EventHandler\AfterCodebasePopulatedInterface;
use Psalm\Plugin\EventHandler\Event\AfterCodebasePopulatedEvent;
use Psalm\Type;
use Psalm\WordPressPlugin\Hooks\CallArgument;

/**
 * Defines the constants of the project that hold a path, such as `define( 'MY_DIR', plugin_dir_path( __FILE__ ) )`, in
 * the process of Psalm. Then Psalm follows `require MY_DIR . 'file.php'` itself, as with a constant that the `autoloader`
 * of psalm.xml defines.
 *
 * Their type is `string`: a site may define them first, so no condition on the value may be reported.
 *
 * @internal
 */
final class PathConstantHandler implements AfterCodebasePopulatedInterface
{
    /** Their values depend on the WordPress installation. */
    private const CORE_CONSTANTS = [
        'ABSPATH', 'WPINC', 'WP_CONTENT_DIR', 'WP_PLUGIN_DIR', 'WPMU_PLUGIN_DIR', 'PLUGINDIR', 'MUPLUGINDIR',
        'WP_LANG_DIR', 'LANGDIR', 'WP_TEMP_DIR', 'UPLOADS', 'UPLOADBLOGSDIR', 'BLOGUPLOADDIR', 'TEMPLATEPATH', 'STYLESHEETPATH',
        'PCLZIP_TEMPORARY_DIR', 'MAGPIE_CACHE_DIR', 'GETID3_INCLUDEPATH', 'GETID3_TEMP_DIR', 'GETID3_HELPERAPPSDIR',
    ];

    private const AUTOLOADER = __DIR__ . '/../autoloader.php';

    /** The `autoloader` of psalm.xml. */
    private static ?string $autoloader = null;

    /** @var array<string, list<array{string, ?Expr, string}>> by the name without the namespace: full name, value and file */
    private static array $definitions = [];

    /** @var array<string, true> the constants that this class defined */
    private static array $defined = [];

    public static function initialize(Config $config): void
    {
        self::$definitions = [];
        if ($config->getProjectFiles() === [] && $config->getProjectDirectories() === []) {
            return;
        }

        $codebase = ProjectAnalyzer::getInstance()->getCodebase();
        $files = HookCollector::getProjectFiles($codebase);
        // the first of several spellings of a path is used
        sort($files);
        foreach ($files as $file_path) {
            // an indented `const` is one of a class, and parsing all those files costs time and memory
            if (preg_match('~\bdefine\s*[(/#]|^const\b~mi', $codebase->getFileContents($file_path)) === 1) {
                self::readDefinitions($codebase, $file_path);
            }
        }

        if ($config->autoloader === null) {
            self::defineConstants($codebase);
        } elseif ($config->autoloader !== self::AUTOLOADER) {
            // the original has to run before defineConstants(), as Psalm crashes if it defines a constant that exists
            self::$autoloader = $config->autoloader;
            $config->autoloader = self::AUTOLOADER;
        }
    }

    public static function runAutoloader(): void
    {
        $config = Config::getInstance();
        $config->autoloader = self::$autoloader;
        ErrorHandler::runProjectCode('loading the autoloader ' . (string) self::$autoloader, $config->requireAutoloader(...));
        self::defineConstants(ProjectAnalyzer::getInstance()->getCodebase());
    }

    /**
     * Psalm stores `mixed` for the value of a function call.
     */
    #[\Override]
    public static function afterCodebasePopulated(AfterCodebasePopulatedEvent $event): void
    {
        foreach ($event->getCodebase()->file_storage_provider->getAll() as $storage) {
            foreach (array_intersect_key($storage->constants, self::$defined) as $name => $type) {
                $storage->constants[$name] = $type->isMixed() ? Type::getString() : $type;
            }
        }
    }

    private static function readDefinitions(Codebase $codebase, string $file_path): void
    {
        $finder = new NodeFinder();
        foreach ($codebase->getStatementsForFile($file_path) as $statement) {
            $namespace = $statement instanceof Stmt\Namespace_ ? $statement->name?->toString() : null;
            foreach ($finder->findInstanceOf($statement, Stmt\Const_::class) as $constants) {
                foreach ($constants->consts as $const) {
                    self::addDefinition(ltrim($namespace . '\\' . $const->name->name, '\\'), $const->value, $file_path);
                }
            }

            foreach ($finder->findInstanceOf($statement, FuncCall::class) as $call) {
                $name = self::getFunctionName($call) === 'define' ? CallArgument::find($call->args, 0, 'constant_name') : null;
                $name = $name === null ? null : ConstFetchAnalyzer::getConstName($name, new NodeDataProvider(), $codebase, new Aliases($namespace));
                if ($name !== null) {
                    self::addDefinition($name, CallArgument::find($call->args, 1, 'value'), $file_path, $call->args);
                }
            }
        }
    }

    /**
     * @param array<Node> $args the parser gives the comment of a value to its argument, if that has no name
     */
    private static function addDefinition(string $name, ?Expr $value, string $file_path, array $args = []): void
    {
        foreach ([$value, ...$args] as $node) {
            // a type of the author wins, so the value counts as unknown
            $value = str_contains((string) $node?->getDocComment(), '@var') ? null : $value;
        }

        // Psalm resolves the name without its namespace, so all constants with this name have to agree
        self::$definitions[(new Name($name))->getLast()][] = [$name, $value, $file_path];
    }

    /**
     * Repeats until nothing changes, as the constants may build on each other in any order.
     */
    private static function defineConstants(Codebase $codebase): void
    {
        $candidates = array_diff_key(self::$definitions, array_flip(self::CORE_CONSTANTS));
        $paths = [];
        do {
            $count = count($paths);
            foreach (array_diff_key($candidates, $paths) as $short_name => $definitions) {
                $values = [];
                foreach ($definitions as [, $value, $file_path]) {
                    $path = $value !== null && self::hasPath($value, $paths) ? self::evaluate($value, $file_path) : null;
                    // `/a/../b` is the same directory as `/b`, but dirname() needs the original
                    $normalized = $path === null ? null : IncludeAnalyzer::getIncludedFilePath(new Scalar\String_($path), null, $file_path, $codebase->config);
                    $values[(string) $normalized] ??= $path;
                }

                $path = count($values) === 1 ? reset($values) : null;
                if ($path !== null) {
                    $paths[$short_name] = true;
                    foreach ($definitions as [$name]) {
                        if (isset(self::$defined[$name]) || ! defined($name) && define($name, $path)) {
                            self::$defined[$name] = true;
                            $codebase->addGlobalConstantType($name, Type::getString());
                        }
                    }
                }
            }
        } while (count($paths) > $count);
    }

    /**
     * @param array<string, true> $paths the names of the constants with a path
     */
    private static function hasPath(Expr $value, array $paths): bool
    {
        return (new NodeFinder())->findFirst($value, static fn(Node $node): bool => $node instanceof Scalar\MagicConst\Dir
            || $node instanceof Scalar\MagicConst\File
            || $node instanceof Expr\ConstFetch && isset($paths[$node->name->getLast()])) !== null;
    }

    private static function evaluate(Expr $expr, string $file_path): ?string
    {
        if ($expr instanceof Expr\BinaryOp\Concat) {
            $left = self::evaluate($expr->left, $file_path);
            $right = self::evaluate($expr->right, $file_path);

            return $left === null || $right === null ? null : $left . $right;
        }

        // an imported constant with the name of another one
        if ($expr instanceof Expr\ConstFetch && $expr->name->getAttribute('resolvedName', $expr->name->toString()) !== $expr->name->toString()) {
            return null;
        }

        if (! $expr instanceof FuncCall) {
            return IncludeAnalyzer::getPathTo($expr, null, $file_path);
        }

        $argument = CallArgument::find($expr->args, 0, '');
        $path = $argument === null ? null : self::evaluate($argument, $file_path);
        // null if it is unpacked
        $levels = isset($expr->args[1]) ? CallArgument::find($expr->args, 1, 'levels') : new Scalar\Int_(1);

        return $path === null ? null : match (self::getFunctionName($expr)) {
            'dirname' => $levels instanceof Scalar\Int_ && $levels->value > 0 ? dirname($path, $levels->value) : null,
            'plugin_dir_path' => rtrim(dirname($path), '/\\') . '/',
            'trailingslashit' => rtrim($path, '/\\') . '/',
            'untrailingslashit' => rtrim($path, '/\\'),
            default => null,
        };
    }

    private static function getFunctionName(FuncCall $call): string
    {
        /** @var ?string $imported */
        $imported = $call->name->getAttribute('resolvedName');

        return $call->name instanceof Name ? strtolower($imported ?? $call->name->toString()) : '';
    }
}
