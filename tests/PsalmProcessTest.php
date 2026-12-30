<?php

namespace Psalm\WordPressPlugin\Tests;

use Composer\InstalledVersions;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psalm\WordPressPlugin\Plugin;

/**
 * What a fixture cannot test: it needs a config or a command line of its own.
 */
#[CoversNothing]
final class PsalmProcessTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/psalm-wp-' . bin2hex(random_bytes(6));
        mkdir($this->dir . '/src', 0777, true);
        mkdir($this->dir . '/vendor');
    }

    protected function tearDown(): void
    {
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }

        rmdir($this->dir);
    }

    #[Test]
    public function same_issues_with_any_number_of_threads(): void
    {
        foreach ([1, 2, 3] as $i) {
            $this->write("src/a_subscriber_$i.php", "<?php\nadd_action( 'order_e2e_$i', function (): void {}, 10, 0 );\n");
            $this->write("src/b_publisher_$i.php", "<?php\ndo_action( 'order_e2e_$i' );\n");
        }

        // a required file is read in full like a project file, its hooks still don't count. The file that needs it
        // comes last: analyzing a do_action() registers the hook too.
        $this->write('vendor/library.php', "<?php\ndo_action( 'order_e2e_vendor' );\n");
        $this->write('src/z_require.php', "<?php\nrequire_once __DIR__ . '/../vendor/library.php';\n");
        $this->write('src/a_undeclared.php', <<<'EOD'
            <?php
            add_action( 'order_e2e_vendor', function (): void {}, 10, 0 );
            add_action( 'order_e2e_typo', function (): void {}, 10, 0 );
            EOD);

        // only the worker that analyzes this file knows "order_e2e_paid", so it is no suggestion.
        $this->write('src/a_resolved_by_analysis.php', <<<'EOD'
            <?php
            $hook = 'order_e2e_' . 'paid';
            do_action( $hook );
            add_action( 'order_e2e_piad', function (): void {}, 10, 0 );
            EOD);

        $this->write('src/a_similar.php', "<?php\nadd_action( 'order_e2e_refudned', function (): void {}, 10, 0 );\n");
        $this->write('src/b_similar.php', "<?php\ndo_action( 'order_e2e_refunded' );\n");

        $expected = [
            'a_resolved_by_analysis.php: HookNotFound: Hook "order_e2e_piad" not found',
            'a_similar.php: HookNotFound: Hook "order_e2e_refudned" not found. Did you mean "order_e2e_refunded"?',
            'a_undeclared.php: HookNotFound: Hook "order_e2e_typo" not found',
            'a_undeclared.php: HookNotFound: Hook "order_e2e_vendor" not found',
        ];
        $hook_issues = static fn(array $issues): array => array_values(array_filter($issues, static fn(string $issue): bool => str_contains($issue, ': Hook')));

        $option = '<reportAllUnknownHooks value="true" />';
        self::assertSame($expected, $hook_issues($this->runPsalm(1, pluginConfig: $option)));
        self::assertSame($expected, $hook_issues($this->runPsalm(3, pluginConfig: $option)));
    }

    #[Test]
    public function broken_docblock_in_another_stub_is_reported(): void
    {
        $this->write('custom_stubs.php', "<?php\n/** @return array{ */\nfunction broken_docblock() {\n    return [];\n}\n");

        $issues = $this->runPsalm(1, stubFile: $this->dir . '/custom_stubs.php');

        self::assertNotEmpty(preg_grep('/^custom_stubs\.php: InvalidDocblock: /', $issues), implode("\n", $issues));
    }

    #[Test]
    public function vendor_stubs_loaded_by_the_user_report_docblock_issues(): void
    {
        $issues = $this->runPsalm(
            1,
            stubFile: (string) realpath(InstalledVersions::getInstallPath('php-stubs/wordpress-stubs') . '/wordpress-stubs.php'),
            pluginConfig: '<useDefaultStubs value="false" />',
        );

        self::assertNotEmpty(preg_grep('/^wordpress-stubs\.php: InvalidDocblock: /', $issues), implode("\n", $issues));
    }

    #[Test]
    public function custom_stubs_keep_their_return_types(): void
    {
        $this->write('custom_stubs.php', <<<'EOD'
            <?php
            /** @return array{title: string} */
            function wp_parse_args($args, $defaults = []) {}
            /** @return list<string> */
            function wp_list_pluck($input_list, $field, $index_key = null) {}
            /** @return int */
            function add_action($hook_name, $callback, $priority = 10, $accepted_args = 1) {}
            /** @return list<string> */
            function _get_cron_array() {}
            EOD);
        $this->write('src/custom_stubs.php', <<<'EOD'
            <?php
            echo strlen( wp_parse_args( [ 'title' => 1 ] )['title'] );
            echo implode( ',', wp_list_pluck( [ [ 'id' => [] ] ], 'id' ) );
            echo dechex( add_action( 'init', static fn() => 1 ) );
            echo implode( ',', _get_cron_array() );
            EOD);

        self::assertSame([], $this->runPsalm(
            1,
            stubFile: $this->dir . '/custom_stubs.php',
            pluginConfig: '<useDefaultStubs value="false" />',
        ));
    }

    #[Test]
    public function private_function_is_an_error_only_on_error_level_1(): void
    {
        $this->write('src/cron.php', "<?php\n_get_cron_array();\n");

        self::assertSame(
            ['cron.php: PrivateWordPressFunction: The function _get_cron_array() is private to WordPress and may change without notice'],
            $this->runPsalm(1, attributes: 'errorLevel="1"'),
        );
        self::assertSame([], $this->runPsalm(1, attributes: 'errorLevel="2"'));
    }

    #[Test]
    public function calls_of_a_redeclared_apply_filters_do_not_mix(): void
    {
        $this->write('src/apply_filters.php', <<<'EOD'
            <?php
            function apply_filters( $name, $value, ...$args ) {
                foreach ( $GLOBALS['filters'][ $name ] ?? [] as $callback ) {
                    $value = $callback( $value, ...$args );
                }

                return $value;
            }
            EOD);
        $this->write('src/fixed.php', "<?php\necho apply_filters( 'fixed', 'Latest posts' );\n");
        $this->write('src/input.php', "<?php\necho apply_filters( 'input', (string) \$_GET['title'] );\n");
        $this->write('src/unprinted.php', "<?php\napply_filters( 'unprinted', (string) \$_GET['title'] );\n");

        $expected = [
            'input.php: TaintedHtml: Detected tainted HTML',
            'input.php: TaintedTextWithQuotes: Detected tainted text with possible quotes',
        ];
        $taint_issues = static fn(array $issues): array => array_values(preg_grep('/: Tainted/', $issues));

        self::assertSame($expected, $taint_issues($this->runPsalm(1)));
        self::assertSame($expected, $taint_issues($this->runPsalm(3, attributes: 'rememberPropertyAssignmentsAfterCall="false"')));
    }

    #[Test]
    public function filter_may_change_a_property_that_psalm_does_not_remember(): void
    {
        $this->write('src/importer.php', <<<'EOD'
            <?php
            final class Importer
            {
                public ?string $error = null;

                public function run(): string
                {
                    if ( $this->error !== null ) {
                        return $this->error;
                    }

                    apply_filters( 'importer_with_object', 1, $this );
                    if ( $this->error !== null ) {
                        return $this->error;
                    }

                    apply_filters( 'importer_without_object', 1 );
                    if ( $this->error !== null ) {
                        return $this->error;
                    }

                    return '';
                }
            }

            echo ( new Importer() )->run();
            EOD);

        self::assertSame([], $this->runPsalm(1, attributes: 'rememberPropertyAssignmentsAfterCall="false"'));
    }

    #[Test]
    public function functions_that_wordpress_defines_for_older_php_versions_exist(): void
    {
        $this->write('src/polyfills.php', <<<'EOD'
            <?php
            namespace Acme;

            echo str_contains( mb_str_pad( 'a', 3 ), 'a' ) || array_first( [ 'a' ] ) === 'b' ? 'yes' : 'no';
            \Missing\str_contains( 'a', 'a' );
            EOD);
        // the rest of the message and the namespace in it depend on the PHP version that runs Psalm
        $undefined = fn(string $pluginConfig = ''): array => preg_replace(
            '/^polyfills\.php: UndefinedFunction: Function (?:Acme\\\\)?(\S+) .*/',
            '$1',
            $this->runPsalm(1, pluginConfig: $pluginConfig, attributes: 'phpVersion="7.4"'),
        );

        self::assertEqualsCanonicalizing(['Missing\str_contains', 'mb_str_pad'], $undefined());
        self::assertEqualsCanonicalizing(['Missing\str_contains', 'array_first', 'mb_str_pad', 'str_contains'], $undefined('<useDefaultStubs value="false" />'));
    }

    #[Test]
    public function class_name_before_4_0_still_loads_the_plugin(): void
    {
        $this->write('src/hook.php', "<?php\nadd_action( 'save_pots', function (): void {} );\n");

        self::assertSame(
            ['hook.php: HookNotFound: Hook "save_pots" not found. Did you mean "save_post"?'],
            $this->runPsalm(1, plugins: '<pluginClass class="PsalmWordPress\Plugin" />'),
        );
    }

    #[Test]
    #[DataProvider('provideEntriesWithBothNames')]
    public function entry_without_options_keeps_those_of_the_other_name(string $plugins): void
    {
        $this->write('custom_stubs.php', "<?php\nfunction add_action(string \$hook_name, callable \$callback): void {}\n");
        $this->write('src/init.php', "<?php\nadd_action( 'init', function (): void {} );\nnew WP_Query();\n");

        self::assertSame([
            'init.php: HookNotFound: Hook "init" not found',
            'init.php: UndefinedClass: Class, interface or enum named WP_Query does not exist',
        ], $this->runPsalm(1, stubFile: $this->dir . '/custom_stubs.php', plugins: $plugins));
    }

    /** @return iterable<string, array{string}> */
    public static function provideEntriesWithBothNames(): iterable
    {
        $old = '<pluginClass class="PsalmWordPress\Plugin"><useDefaultStubs value="false" /><useDefaultHooks value="false" /><reportAllUnknownHooks value="true" /></pluginClass>';
        $new = '<pluginClass class="Psalm\WordPressPlugin\Plugin" />';

        yield 'options first' => [$old . $new];
        yield 'options last' => [$new . $old];
    }

    #[Test]
    public function authoritative_class_map_has_the_class_name_before_4_0(): void
    {
        $this->write('composer.json', json_encode(
            ['autoload' => ['psr-4' => ['PsalmWordPress\\' => dirname(__DIR__) . '/compat/']]],
            JSON_THROW_ON_ERROR,
        ));
        // the caller's variables could point Composer at another project
        exec('env -u COMPOSER -u COMPOSER_VENDOR_DIR composer dump-autoload -a --no-interaction --working-dir=' . escapeshellarg($this->dir) . ' 2>&1', $output, $exitCode);

        self::assertSame(0, $exitCode, implode("\n", $output));
        self::assertArrayHasKey('PsalmWordPress\Plugin', require $this->dir . '/vendor/composer/autoload_classmap.php');
    }

    private function write(string $name, string $code): void
    {
        file_put_contents("$this->dir/$name", $code);
    }

    /**
     * Analyzes the src directory with the plugin.
     *
     * @return list<string> the issues as "file: type: message", sorted
     */
    private function runPsalm(
        int $threads,
        ?string $stubFile = null,
        string $pluginConfig = '',
        ?string $plugins = null,
        string $attributes = '',
    ): array {
        $stubs = $stubFile === null ? '' : "<stubs><file name=\"$stubFile\" /></stubs>";
        $plugins ??= sprintf('<pluginClass class="%s">%s</pluginClass>', Plugin::class, $pluginConfig);
        if (!is_file("$this->dir/src/empty.php")) {
            $this->write('src/empty.php', "<?php\n");
        }

        $this->write('psalm.xml', <<<EOD
            <?xml version="1.0"?>
            <psalm xmlns="https://getpsalm.org/schema/config" resolveFromConfigFile="false" $attributes>
                <projectFiles>
                    <directory name="$this->dir/src" />
                </projectFiles>
                $stubs
                <plugins>
                    $plugins
                </plugins>
            </psalm>
            EOD);

        $root = dirname(__DIR__);
        $process = proc_open(
            [PHP_BINARY, $root . '/vendor/bin/psalm', '-c', $this->dir . '/psalm.xml', '--no-cache', '--no-progress', '--output-format=json', '--threads=' . $threads],
            [1 => ['pipe', 'w'], 2 => ['file', $this->dir . '/stderr', 'w']],
            $pipes,
            $this->dir, // in $root Psalm takes the polyfills of our vendor for a part of the project
        );
        self::assertIsResource($process);
        $output = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        proc_close($process);

        $issues = json_decode($output, true);
        self::assertIsArray($issues, $output . file_get_contents($this->dir . '/stderr'));

        $lines = array_map(
            static fn(array $issue): string => basename($issue['file_name']) . ': ' . $issue['type'] . ': ' . $issue['message'],
            $issues,
        );
        sort($lines);

        return $lines;
    }
}
