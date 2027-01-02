<?php

namespace Psalm\WordPressPlugin\Handler;

use PhpParser\Node\Expr;
use Psalm\Codebase;
use Psalm\CodeLocation;
use Psalm\IssueBuffer;
use Psalm\Plugin\EventHandler\AfterCodebasePopulatedInterface;
use Psalm\Plugin\EventHandler\AfterEveryFunctionCallAnalysisInterface;
use Psalm\Plugin\EventHandler\AfterMethodCallAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterCodebasePopulatedEvent;
use Psalm\Plugin\EventHandler\Event\AfterEveryFunctionCallAnalysisEvent;
use Psalm\Plugin\EventHandler\Event\AfterMethodCallAnalysisEvent;
use Psalm\StatementsSource;
use Psalm\WordPressPlugin\Hooks\DeprecatedCoreHooks;
use Psalm\WordPressPlugin\Hooks\HookFile;
use Psalm\WordPressPlugin\Issue\RequiresNewerWordPress;
use Psalm\WordPressPlugin\MinimumVersion;
use Psalm\WordPressPlugin\PackageDirectory;
use Psalm\WordPressPlugin\ProjectFunction;

/**
 * Reports calls of functions and methods that are newer than the oldest WordPress version that the project supports.
 *
 * The check that the function exists can be far from the call: in the caller, in the file that loads this one, or a hook
 * that only newer versions fire. So a sign that the project knows a version is enough to report nothing of that version.
 *
 * @internal
 */
final class RequiresNewerWordPressHandler implements AfterCodebasePopulatedInterface, AfterEveryFunctionCallAnalysisInterface, AfterMethodCallAnalysisInterface
{
    /**
     * Functions and classes are indented by 4 spaces, methods by 8. The first "@since" of a docblock is the version that
     * added the function, the others tell about its parameters. Libraries in a namespace count their own versions.
     */
    private const DECLARATIONS = <<<'REGEXP'
        ~^namespace\ \w(?:\N*\R(?!\}))*+(*SKIP)(*FAIL)
        |^\ {4}(\ {4})?
        (?:/\*\*(?:(?!@since|\*/).)*+(?:@since\s+(?:MU\ \()?(\d+\.\d))?+(?>.*?\*/)\s+(?:\#\[\N*\s+)*+)?+
        (?:[a-z]+\ )*?(function|class|interface|trait|enum)\ &?(\w+)~xms
        REGEXP;

    /**
     * A name in quotes, a version in quotes or after "<" or ">" (but not the one of PHP), a class before "::class" or
     * after "instanceof", and a declared function (not a method or a comment).
     */
    private const SIGNS = <<<'REGEXP'
        ~(?|php_?version\w*+[\s(),<>=!]*+['"]?\d\.\d
        |['"]\\*([\w/-]+)['"]
        |(?:['"]|(?<!=)[<>]=?\s*)(\d\.\d)\b
        |\b(\w++)\s*+::\s*class\b
        |\binstanceof\s+\\?(\w+)
        |(?:^|<\?php|\*/|[;{}])[ \t]*+function\s+&?(\w+))~xim
        REGEXP;

    /**
     * WordPress before 6.1 does not load the render.php of a block, which calls get_block_wrapper_attributes(). The
     * others are older than their first "@since", which tells about a change.
     */
    private const NEVER_REPORTED = [
        'get_block_wrapper_attributes',
        'block_core_comment_template_render_comments',
        'render_block_core_pattern',
        'render_block_core_post_template',
        'render_block_core_post_title',
        'render_block_core_search',
    ];

    public static ?MinimumVersion $minimum = null;

    /** @var array<string, string> the functions and methods to report, with the version that added them */
    private static array $versions = [];

    /** @var array<string, string> the newest version that a file has a sign of */
    private static array $newestSigns = [];

    #[\Override]
    public static function afterCodebasePopulated(AfterCodebasePopulatedEvent $event): void
    {
        self::$versions = self::$newestSigns = [];
        if (self::$minimum === null) {
            return;
        }

        $codebase = $event->getCodebase();
        // Psalm drops the tag, and does not parse stubs that are in its cache: read the text
        $stubs = $codebase->getFileContents(PackageDirectory::get('php-stubs/wordpress-stubs') . '/wordpress-stubs.php');
        [ $functions, $classes, $methods ] = self::findNewer($stubs, self::$minimum->version);

        $hooks = PackageDirectory::get('wp-hooks/wordpress-core') . '/hooks';
        $signs = self::collectSigns($codebase, $functions + $classes, array_change_key_case(
            HookFile::getVersions($hooks . '/actions.json') + HookFile::getVersions($hooks . '/filters.json') + DeprecatedCoreHooks::getVersions(),
        ));
        self::$versions = array_diff_key(array_diff($functions + $methods, $signs), array_flip(self::NEVER_REPORTED));
    }

    #[\Override]
    public static function afterEveryFunctionCallAnalysis(AfterEveryFunctionCallAnalysisEvent $event): void
    {
        $function_id = $event->getFunctionId();
        $source = $event->getStatementsSource();
        $version = self::getVersion($function_id, $source);
        if ($version !== null && ! ProjectFunction::isDeclared($function_id, $event->getExpr(), $source, $event->getCodebase())) {
            self::report('function ' . $function_id, $version, $event->getExpr(), $source);
        }
    }

    #[\Override]
    public static function afterMethodCallAnalysis(AfterMethodCallAnalysisEvent $event): void
    {
        $method_id = $event->getDeclaringMethodId();
        $source = $event->getStatementsSource();
        $version = self::getVersion($method_id, $source);
        if ($version === null) {
            return;
        }

        // such as method_exists( $error, 'has_errors' ) or is_callable( 'WP_Error::has_errors' )
        $quoted_name = '/[\'":]' . explode('::', $method_id)[1] . '[\'"]/i';
        if (preg_match($quoted_name, $event->getCodebase()->getFileContents($source->getFilePath())) !== 1) {
            self::report('method ' . $method_id, $version, $event->getExpr(), $source);
        }
    }

    /**
     * The version that added the function or method, null if the call is fine.
     */
    private static function getVersion(string $id, StatementsSource $source): ?string
    {
        $version = self::$versions[strtolower($id)] ?? null;
        $newest_sign = self::$newestSigns[$source->getFilePath()] ?? '0';

        return $version === null || version_compare($newest_sign, $version, '>=') ? null : $version;
    }

    private static function report(string $name, string $version, Expr $call, StatementsSource $source): void
    {
        IssueBuffer::accepts(
            new RequiresNewerWordPress(
                sprintf('The %s() needs WordPress %s, but the minimum version in %s is %s', $name, $version, (string) self::$minimum?->source, (string) self::$minimum?->version),
                new CodeLocation($source, $call),
            ),
            $source->getSuppressedIssues(),
        );
    }

    /**
     * @return list{array<string, string>, array<string, string>, array<string, string>} functions, classes and methods with their version
     */
    private static function findNewer(string $stubs, string $minimum): array
    {
        $functions = $classes = $methods = $older_methods = [];
        $class = $class_version = '';
        preg_match_all(self::DECLARATIONS, $stubs, $declarations, PREG_SET_ORDER);
        foreach ($declarations as [ , $method_indent, $version, $kind, $name ]) {
            $name = strtolower($name);
            $is_newer = version_compare($version, $minimum, '>'); // false without a version
            if ($method_indent !== '') {
                if ($class_version === '' && $version !== '') { // such as WP_Theme_JSON, it is as old as its oldest method
                    $classes[$class] = min($classes[$class] ?? $version, $version);
                }

                if (! $is_newer) {
                    $older_methods[$name] = true;
                } elseif (! isset($classes[$class])) { // an object of a newer class proves the version
                    $methods[$name]["$class::$name"] = $version;
                }
            } elseif ($kind !== 'function') {
                $class = $name;
                $class_version = $version;
                if ($is_newer) {
                    $classes[$name] = $version;
                }
            } elseif ($is_newer) {
                $functions[$name] = $version;
            }
        }

        // a method can override an older one of a parent class, such as WP_Scripts::add_data()
        $methods = array_values(array_diff_key($methods, $older_methods));

        return [ $functions, $classes, array_merge(...$methods) ];
    }

    /**
     * @param array<string, string> $declarations functions and classes with their version
     * @param array<string, string> $hooks the same for hooks, which can have the name of a function
     * @return array<string, string> the versions that the project has a sign of
     */
    private static function collectSigns(Codebase $codebase, array $declarations, array $hooks): array
    {
        $signs = [];
        // the main file can be outside of the projectFiles of psalm.xml
        $root_files = MinimumVersion::getFiles($codebase->config->base_dir, MinimumVersion::PHP_FILES);
        foreach (array_unique([ ...HookCollector::getFiles($codebase), ...$root_files ]) as $file_path) {
            try {
                preg_match_all(self::SIGNS, $codebase->getFileContents($file_path), $matches);
            } catch (\Exception) {
                continue; // the file is gone
            }

            $versions = [ '0' ];
            foreach ($matches[1] as $name) {
                $name = strtolower($name);
                $versions[] = $declarations[$name] ?? (str_contains($name, '.') ? $name : '0');
                $versions[] = $hooks[$name] ?? '0';
            }

            self::$newestSigns[$file_path] = max($versions);
            $signs += array_combine($versions, $versions);
        }

        return $signs;
    }
}
