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
    #[DataProvider('provideFileOrders')]
    public function newer_functions_are_the_same_in_every_run(string $calls, string $checks): void
    {
        $this->write('shop.php', "<?php\n/*\nPlugin Name: Shop\nRequires at least: 6.3\n*/\n");
        $this->write("src/{$calls}_calls.php", <<<'EOD'
            <?php
            namespace Shop;

            require_once __DIR__ . '/../vendor/library.php';

            function register_abilities(): void {
                wp_has_ability( 'shop/price' ); // since 6.9, as the hook
            }

            get_block_bindings_source( 'shop/price' ); // since 6.5
            wp_unique_id_from_values( [ 'price' => 1 ] ); // since 6.8, the check is in another file
            wp_get_block_style_variation_name_from_class( 'shop' ); // since 6.6, the project declares it
            wp_get_admin_notice( 'Saved' ); // since 6.4, the project declares it
            \wp_get_wp_version(); // since 6.7, the library declares it
            EOD);
        $this->write("src/{$checks}_loader.php", "<?php\nif ( function_exists( 'wp_fast_hash' ) && class_exists( 'WP_Theme_JSON' ) ) {\n    require_once __DIR__ . '/{$calls}_calls.php';\n}\n");
        $this->write("src/{$checks}_polyfill.php", "<?php namespace Shop; /** @return string */ function wp_get_block_style_variation_name_from_class( string \$class ): string { return \$class; } function wp_get_admin_notice( string \$message ): string { return \$message; }\n");
        $this->write("src/{$checks}_hooks.php", "<?php\nadd_action( 'wp_abilities_api_init', 'Shop\\register_abilities' );\n");
        $this->write('vendor/library.php', "<?php\nfunction wp_get_wp_version(): string {\n    return '';\n}\n");

        $expected = ["{$calls}_calls.php: RequiresNewerWordPress: The function get_block_bindings_source() needs WordPress 6.5, but the minimum version in shop.php is 6.3"];
        $newer = static fn(array $issues): array => array_values(preg_grep('/: RequiresNewerWordPress:/', $issues));

        self::assertSame($expected, $newer($this->runPsalm(1)));
        self::assertSame($expected, $newer($this->runPsalm(3)));
        self::assertSame($expected, $newer($this->runPsalm(1, path: "src/{$calls}_calls.php")));
    }

    /** @return iterable<string, array{string, string}> */
    public static function provideFileOrders(): iterable
    {
        yield 'calls first' => ['a', 'z'];
        yield 'checks first' => ['z', 'a'];
    }

    #[Test]
    public function main_file_outside_of_the_project_files_can_check_the_version(): void
    {
        $this->write('shop.php', "<?php\n/*\nPlugin Name: Shop\nRequires at least: 5.5\n*/\nif ( function_exists( 'get_block_wrapper_attributes' ) && class_exists( 'WP_Theme_JSON' ) ) {\n    require __DIR__ . '/src/price.php';\n}\n");
        $this->write('src/price.php', "<?php\nwp_is_json_media_type( 'application/json' ); // since 5.6, as the function that shop.php checks\nget_block_templates(); // since 5.8, as the oldest method of the class\nwp_get_inline_script_tag( 'shop();' ); // since 5.7, as the function of polyfill.php\nget_block_bindings_source( 'shop/price' );\n");
        $this->write('src/polyfill.php', "<?php function wp_robots(): void {}\n");

        self::assertSame(
            ['price.php: RequiresNewerWordPress: The function get_block_bindings_source() needs WordPress 6.5, but the minimum version in shop.php is 5.5'],
            $this->runPsalm(1),
        );
    }

    #[Test]
    public function deprecated_hook_is_a_sign_of_the_version_that_added_it(): void
    {
        $this->write('shop.php', "<?php\n/*\nPlugin Name: Shop\nRequires at least: 5.4\n*/\n");
        $this->write('src/sitemaps.php', <<<'EOD'
            <?php
            // since 5.5, as the function, and deprecated in 7.2
            add_filter( 'wp_sitemaps_stylesheet_url', function ( string $url ): string {
                return wp_get_environment_type() === 'local' ? '' : $url;
            } );
            wp_is_json_media_type( 'application/json' );
            EOD);

        self::assertSame(
            ['sitemaps.php: RequiresNewerWordPress: The function wp_is_json_media_type() needs WordPress 5.6, but the minimum version in shop.php is 5.4'],
            $this->runPsalm(1),
        );
    }

    #[Test]
    public function newer_functions_need_a_minimum_version_and_the_default_stubs(): void
    {
        $this->write('vendor/custom_stubs.php', "<?php\nfunction get_block_bindings_source(string \$source_name): void {}\n");
        $this->write('src/price.php', "<?php\nget_block_bindings_source( 'shop/price' );\n");
        self::assertSame([], $this->runPsalm(1));

        $this->write('shop.php', "<?php\n/*\nPlugin Name: Shop\nRequires at least: 6.3\n*/\n");
        self::assertSame([], $this->runPsalm(1, stubFile: $this->dir . '/vendor/custom_stubs.php', pluginConfig: '<useDefaultStubs value="false" />'));
        // the hook is a sign for its version also without the hooks of WordPress
        $this->write('src/abilities.php', "<?php\nadd_action( 'wp_abilities_api_init', function (): void {\n    wp_has_ability( 'shop/price' );\n} );\n");
        self::assertSame(
            ['price.php: RequiresNewerWordPress: The function get_block_bindings_source() needs WordPress 6.5, but the minimum version in shop.php is 6.3'],
            $this->runPsalm(1, pluginConfig: '<useDefaultHooks value="false" />'),
        );
        self::assertSame(
            ['price.php: RequiresNewerWordPress: The function get_block_bindings_source() needs WordPress 6.5, but the minimum version in psalm.xml is 6.4'],
            $this->runPsalm(1, pluginConfig: '<minimumWordPressVersion value="6.4" />'),
        );
        self::assertSame([], $this->runPsalm(1, pluginConfig: '<minimumWordPressVersion value="6.5" />'));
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
     * @param int|string|null ...$options the parameters of getPsalmIssues()
     * @return list<string> the issues as "file: type: message", sorted
     */
    private function runPsalm(int|string|null ...$options): array
    {
        $lines = array_map(
            static fn(array $issue): string => "$issue[file]: $issue[type]: $issue[message]",
            $this->getPsalmIssues(...$options),
        );
        sort($lines);

        return $lines;
    }
}
