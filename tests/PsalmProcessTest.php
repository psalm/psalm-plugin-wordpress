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

        $expected = [
            'a_undeclared.php: HookNotFound: Hook "order_e2e_typo" not found',
            'a_undeclared.php: HookNotFound: Hook "order_e2e_vendor" not found',
        ];
        $hook_issues = static fn(array $issues): array => array_values(array_filter($issues, static fn(string $issue): bool => str_contains($issue, ': Hook')));

        self::assertSame($expected, $hook_issues($this->runPsalm(1)));
        self::assertSame($expected, $hook_issues($this->runPsalm(3)));
    }

    #[Test]
    public function include_through_a_constant_of_any_file_is_followed(): void
    {
        $this->write('src/a_include.php', "<?php\nrequire SHOP_DIR . 'part.inc';\necho shop_name();\n");
        $this->write('src/b_missing.php', "<?php\nrequire SHOP_DIR . 'gone.php';\n");
        $this->write('src/part.inc', "<?php\nfunction shop_name(): string { return 'shop'; }\n");
        $this->write('src/plugin.php', "<?php\ndefine( 'SHOP_DIR', plugin_dir_path( __FILE__ ) );\n");

        $expected = ['b_missing.php: MissingFile: Cannot find file ' . realpath($this->dir) . '/src/gone.php to include'];
        self::assertSame($expected, $this->runPsalm(1));
        self::assertSame($expected, $this->runPsalm(3));
        self::assertSame([], $this->runPsalm(1, files: ["$this->dir/src/a_include.php"]));

        $issues = $this->runPsalm(1, pluginConfig: '<useDefaultStubs value="false" />');
        self::assertCount(2, preg_grep('/: UnresolvableInclude: /', $issues) ?: [], implode("\n", $issues));
    }

    #[Test]
    public function autoloader_can_define_the_path_constants_first(): void
    {
        $this->write('bootstrap.php', "<?php\ndefine( 'SHOP_DIR', __DIR__ . '/moved/' );\ndefine( 'SHOP_LOG_DIR', false );\nfunction shop_boot(): void {}\n");
        $this->write('src/plugin.php', <<<'EOD'
            <?php
            if ( ! defined( 'SHOP_DIR' ) ) { define( 'SHOP_DIR', plugin_dir_path( __FILE__ ) ); }
            define( 'SHOP_INC', plugin_dir_path( __FILE__ ) . 'inc/' );
            shop_boot();
            EOD);
        $this->write('src/uses.php', "<?php\nrequire SHOP_DIR . 'gone.php';\nrequire SHOP_INC . 'gone.php';\n");

        // the bootstrap turned this one off
        $this->write('src/flag.php', <<<'EOD'
            <?php
            function shop_logs(): bool {
                require_once __DIR__ . '/log.php';
                return SHOP_LOG_DIR === false;
            }
            EOD);
        $this->write('src/log.php', "<?php\nif ( ! defined( 'SHOP_LOG_DIR' ) ) { define( 'SHOP_LOG_DIR', plugin_dir_path( __FILE__ ) ); }\n");

        $dir = (string) realpath($this->dir);
        $expected = [
            "uses.php: MissingFile: Cannot find file $dir/moved/gone.php to include",
            "uses.php: MissingFile: Cannot find file $dir/src/inc/gone.php to include",
        ];
        $both_names = '<pluginClass class="PsalmWordPress\Plugin" /><pluginClass class="Psalm\WordPressPlugin\Plugin" />';
        self::assertSame($expected, $this->runPsalm(1, autoloader: "$this->dir/bootstrap.php"));
        self::assertSame($expected, $this->runPsalm(1, plugins: $both_names, autoloader: "$this->dir/bootstrap.php"));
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
            EOD);
        $this->write('src/custom_stubs.php', <<<'EOD'
            <?php
            echo strlen( wp_parse_args( [ 'title' => 1 ] )['title'] );
            echo implode( ',', wp_list_pluck( [ [ 'id' => [] ] ], 'id' ) );
            echo dechex( add_action( 'init', static fn() => 1 ) );
            EOD);

        self::assertSame([], $this->runPsalm(
            1,
            stubFile: $this->dir . '/custom_stubs.php',
            pluginConfig: '<useDefaultStubs value="false" />',
        ));
    }

    #[Test]
    public function class_name_before_4_0_still_loads_the_plugin(): void
    {
        $this->write('src/hook.php', "<?php\nadd_action( 'no_such_hook', function (): void {} );\n");

        self::assertSame(
            ['hook.php: HookNotFound: Hook "no_such_hook" not found'],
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
        $old = '<pluginClass class="PsalmWordPress\Plugin"><useDefaultStubs value="false" /><useDefaultHooks value="false" /></pluginClass>';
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
     * Analyzes the src directory with the plugin, or only some files.
     *
     * @param list<string> $files
     * @return list<string> the issues as "file: type: message", sorted
     */
    private function runPsalm(
        int $threads,
        ?string $stubFile = null,
        string $pluginConfig = '',
        ?string $plugins = null,
        ?string $autoloader = null,
        array $files = [],
    ): array {
        $autoloader = $autoloader === null ? '' : "autoloader=\"$autoloader\"";
        $stubs = $stubFile === null ? '' : "<stubs><file name=\"$stubFile\" /></stubs>";
        $plugins ??= sprintf('<pluginClass class="%s">%s</pluginClass>', Plugin::class, $pluginConfig);
        if (!is_file("$this->dir/src/empty.php")) {
            $this->write('src/empty.php', "<?php\n");
        }

        $this->write('psalm.xml', <<<EOD
            <?xml version="1.0"?>
            <psalm xmlns="https://getpsalm.org/schema/config" resolveFromConfigFile="false" $autoloader>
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
            [PHP_BINARY, $root . '/vendor/bin/psalm', '-c', $this->dir . '/psalm.xml', '--no-cache', '--no-progress', '--output-format=json', '--threads=' . $threads, ...$files],
            [1 => ['pipe', 'w'], 2 => ['file', $this->dir . '/stderr', 'w']],
            $pipes,
            $root,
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
