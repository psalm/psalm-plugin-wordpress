<?php

namespace Psalm\WordPressPlugin\Tests;

use Composer\InstalledVersions;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * What a fixture cannot test: it needs a config or a command line of its own.
 */
#[CoversNothing]
final class PsalmProcessTest extends TestCase
{
    use RunsPsalm;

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
    public function same_nonce_checks_with_any_order_of_files_and_number_of_threads(): void
    {
        $this->write('src/callbacks.php', <<<'EOD'
            <?php
            function e2e_save(): void { update_option( 'e2e', $_POST['e2e'] ); }
            function e2e_vote(): void { update_option( 'e2e', $_POST['e2e'] ); }
            function e2e_two(): void { update_option( 'e2e', $_POST['e2e'] ); }
            function e2e_fired(): void { update_option( 'e2e', $_POST['e2e'] ); }
            function e2e_guarded(): void { update_option( 'e2e', $_POST['e2e'] ); }
            final class E2eHooks { public const GUARDED = 'wp_ajax_e2e_guarded'; }
            do_action( 'wp_ajax_e2e_fired' );
            EOD);
        $register = <<<'EOD'
            <?php
            add_action( 'wp_ajax_e2e_save', 'e2e_save' );
            add_action( 'wp_ajax_e2e_vote', 'e2e_vote' );
            add_action( 'wp_ajax_e2e_fired', 'e2e_fired' );
            add_action( 'wp_ajax_e2e_guarded', 'e2e_guarded' );
            add_action( 'admin_post_e2e_two', 'e2e_two' );
            EOD;
        $public = "<?php\nadd_action( 'wp_ajax_nopriv_e2e_vote', 'e2e_vote' );\nadd_action( 'wp_ajax_e2e_two', 'e2e_two' );\n";
        // the name of the hook is only in another file
        $this->write('src/guard.php', "<?php\nadd_action( E2eHooks::GUARDED, static function (): void { check_ajax_referer( 'e2e' ); }, 1 );\n");

        $expected = ['callbacks.php: admin_post_e2e_two', 'callbacks.php: wp_ajax_e2e_save'];
        foreach ([ [ $register, $public ], [ $public, $register ] ] as [ $first, $last ]) {
            $this->write('src/a.php', $first);
            $this->write('src/z.php', $last);

            self::assertSame($expected, $this->getUncheckedHooks($this->runPsalm(1)));
            self::assertSame($expected, $this->getUncheckedHooks($this->runPsalm(3)));
        }

        // the second run reads the cache of the first one
        self::assertSame($expected, $this->getUncheckedHooks($this->runPsalm(1, useCache: true)));
        self::assertSame($expected, $this->getUncheckedHooks($this->runPsalm(1, useCache: true)));
    }

    #[Test]
    public function run_on_one_file_reports_no_more_nonce_checks_than_on_the_project(): void
    {
        $this->write('src/save.php', "<?php\nadd_action( 'wp_ajax_e2e_save', static function (): void { update_option( 'e2e', \$_POST['e2e'] ); } );\n");
        self::assertSame(['save.php: wp_ajax_e2e_save'], $this->getUncheckedHooks($this->runPsalm(1, path: 'src/save.php')));

        // Psalm doesn't read the class if it analyses only the other file
        $this->write('src/hooks.php', "<?php\nfinal class E2eHooks { public const SAVE = 'wp_ajax_e2e_save'; }\n");
        $this->write('src/guard.php', "<?php\nadd_action( E2eHooks::SAVE, static function (): void { check_ajax_referer( 'e2e' ); }, 1 );\n");
        self::assertSame([], $this->getUncheckedHooks($this->runPsalm(1)));
        self::assertSame([], $this->getUncheckedHooks($this->runPsalm(1, path: 'src/save.php')));
    }

    #[Test]
    public function hook_that_wordpress_fires_is_no_request_without_the_default_hooks(): void
    {
        $this->write('src/ajax.php', <<<'EOD'
            <?php
            add_action( 'wp_ajax_crop_image_pre_save', function ( string $context, int $id ): void { update_option( 'e2e', $id ); }, 10, 2 );
            add_action( 'wp_ajax_cropped_attachment_id', function ( int $id ): int { update_option( 'e2e', $id ); return $id; } );
            add_action( 'wp_ajax_e2e_crop', function (): void { update_option( 'e2e', $_POST['id'] ); } );
            EOD);

        self::assertSame(['ajax.php: wp_ajax_e2e_crop'], $this->getUncheckedHooks($this->runPsalm(1, pluginConfig: '<useDefaultHooks value="false" />')));
    }

    #[Test]
    public function nonce_check_may_be_in_a_function_of_another_stub(): void
    {
        $this->write('custom_stubs.php', "<?php\nfunction shop_start_request(): void {}\n");
        $this->write('src/ajax.php', <<<'EOD'
            <?php
            add_action( 'wp_ajax_e2e_stub', function (): void { shop_start_request(); wp_delete_post( (int) $_POST['id'] ); } );
            add_action( 'wp_ajax_e2e_wordpress', function (): void { nocache_headers(); wp_delete_post( (int) $_POST['id'] ); } );
            EOD);

        self::assertSame(['ajax.php: wp_ajax_e2e_wordpress'], $this->getUncheckedHooks($this->runPsalm(1, stubFile: $this->dir . '/custom_stubs.php')));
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
    public function issue_handler_of_the_user_brings_back_an_issue_of_templates(): void
    {
        $this->write('src/template.php', "<?php\nglobal \$post;\necho \$title;\n");

        $issues = $this->runPsalm(1, elements: '<issueHandlers><UndefinedGlobalVariable errorLevel="error" /></issueHandlers>');

        self::assertSame(
            ['template.php: UndefinedGlobalVariable: Cannot find referenced variable $title in global scope'],
            array_values(preg_grep('/: (InvalidGlobal|UndefinedGlobalVariable):/', $issues)),
        );
    }

    #[Test]
    public function check_of_a_global_is_reported_only_for_a_type_of_the_user(): void
    {
        $this->write('src/wpdb.php', <<<'EOD'
            <?php
            function has_wpdb(): bool {
                global $wpdb;
                if ( ! $wpdb ) {
                    return false;
                }

                return true;
            }
            if ( ! $wpdb ) {
                return;
            }
            EOD);

        self::assertSame([], $this->runPsalm(1, attributes: 'errorLevel="4"'));
        // the same type as the one of the plugin
        self::assertSame(
            [
                'wpdb.php: TypeDoesNotContainType: Type wpdb for $wpdb is never falsy',
                'wpdb.php: TypeDoesNotContainType: Type wpdb for $wpdb is never falsy',
            ],
            $this->runPsalm(1, attributes: 'errorLevel="4"', elements: '<globals><var name="wpdb" type="wpdb" /></globals>'),
        );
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
    public function wp_parse_str_writes_an_undefined_variable_without_helper_stubs(): void
    {
        $this->write('src/parse_str.php', <<<'EOD'
            <?php
            wp_parse_str( 'a=1', $undefined );
            $defined = '';
            wp_parse_str( 'a=1', $defined );
            echo count( $undefined ), count( $defined );
            EOD);

        self::assertSame([], $this->runPsalm(1, attributes: 'rememberPropertyAssignmentsAfterCall="false"'));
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

    /**
     * @param list<string> $issues
     * @return list<string> the files and hooks of MissingNonceCheck
     */
    private function getUncheckedHooks(array $issues): array
    {
        return array_values(preg_replace('/^(\S+: )MissingNonceCheck: The callback of "(\w+)".*/', '$1$2', preg_grep('/: MissingNonceCheck: /', $issues)));
    }

    /**
     * @param bool|int|string|null ...$options the parameters of getPsalmIssues()
     * @return list<string> the issues as "file: type: message", sorted
     */
    private function runPsalm(bool|int|string|null ...$options): array
    {
        $lines = array_map(
            static fn(array $issue): string => "$issue[file]: $issue[type]: $issue[message]",
            $this->getPsalmIssues(...$options),
        );
        sort($lines);

        return $lines;
    }
}
