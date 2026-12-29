<?php

namespace PsalmWordPress\Tests;

use Psalm\Context;
use Psalm\Exception\CodeException;

/**
 * The hooks of all files are known before any of them is analyzed.
 *
 * Plugin::$hooks survives between tests: every test needs hook names of its own.
 */
class HookOrderTest extends BaseTestCase
{
    public function testSubscriptionInAFileAnalyzedWithoutTheDeclaringOne(): void
    {
        $subscriber = $this->addSourceFile('subscriber.php', <<<'EOD'
			<?php
			add_action( 'order_plain', function (): void {}, 10, 0 );
			EOD);
        $this->addSourceFile('publisher.php', <<<'EOD'
			<?php
			do_action( 'order_plain' );
			EOD);

        $this->expectNotToPerformAssertions();
        $this->analyzeFile($subscriber, new Context());
    }

    public function testHookNamesInClassConstants(): void
    {
        $hooks = $this->addSourceFile('Hooks.php', <<<'EOD'
			<?php
			namespace Shop;

			class Hooks {
				public const LOADED = 'order_const_loaded';
				public const SAVED = 'order_const_saved';

				public function load(): void {
					do_action( self::LOADED );
				}
			}
			EOD);
        $publisher = $this->addSourceFile('save.php', <<<'EOD'
			<?php
			use Shop\Hooks;

			do_action( Hooks::SAVED );
			EOD);
        $subscriber = $this->addSourceFile('Subscriber.php', <<<'EOD'
			<?php
			namespace Shop;

			class Subscriber {
				private const LOADED = Hooks::LOADED;

				public function register(): void {
					add_action( self::LOADED, function (): void {}, 10, 0 );
					add_action( Hooks::SAVED, function (): void {}, 10, 0 );
				}
			}
			EOD);
        // Psalm scans all project files before the analysis
        $this->project_analyzer->getCodebase()->scanner->addFilesToDeepScan([ $hooks => $hooks, $publisher => $publisher ]);

        $this->expectNotToPerformAssertions();
        $this->analyzeFile($subscriber, new Context());
    }

    public function testUndeclaredHookNameInAClassConstant(): void
    {
        $file = $this->addSourceFile('typo.php', <<<'EOD'
			<?php
			class Typo {
				private const HOOK = 'order_nobody_declares';

				public function register(): void {
					add_action( self::HOOK, function (): void {}, 10, 0 );
				}
			}
			EOD);

        $this->expectException(CodeException::class);
        $this->expectExceptionMessage('Hook "order_nobody_declares" not found');
        $this->analyzeFile($file, new Context());
    }

    public function testFullyDynamicNameSaysNothingAboutOtherFiles(): void
    {
        $this->addSourceFile('run.php', <<<'EOD'
			<?php
			function run( string $hook ): void {
				do_action( $hook );
			}
			EOD);
        $subscriber = $this->addSourceFile('listen.php', <<<'EOD'
			<?php
			function listen( string $hook ): void {
				add_action( $hook, function ( string $value ): void {}, 10, 1 );
			}
			EOD);

        $this->expectNotToPerformAssertions();
        $this->analyzeFile($subscriber, new Context());
    }

    public function testNameWithOnlyASeparatorMatchesSubscriptions(): void
    {
        // the pattern stays in Plugin::$hooks and matches any name with a slash: no other test may expect one to be unknown
        $this->addSourceFile('publish.php', <<<'EOD'
			<?php
			function publish( string $group, string $event ): void {
				do_action( $group . '/' . $event );
			}
			EOD);
        $subscriber = $this->addSourceFile('saved.php', <<<'EOD'
			<?php
			add_action( 'order_group/saved', function (): void {}, 10, 0 );
			EOD);

        $this->expectNotToPerformAssertions();
        $this->analyzeFile($subscriber, new Context());
    }

    public function testSameIssuesWithAnyNumberOfThreads(): void
    {
        $dir = sys_get_temp_dir() . '/psalm-wp-hook-order-' . bin2hex(random_bytes(6));
        mkdir($dir . '/src', 0777, true);
        mkdir($dir . '/vendor');

        try {
            foreach ([ 1, 2, 3 ] as $i) {
                file_put_contents("$dir/src/a_subscriber_$i.php", "<?php\nadd_action( 'order_e2e_$i', function (): void {}, 10, 0 );\n");
                file_put_contents("$dir/src/b_publisher_$i.php", "<?php\ndo_action( 'order_e2e_$i' );\n");
            }

            // a required file is read in full like a project file, its hooks still don't count. The file that needs it
            // comes last: analyzing a do_action() registers the hook too.
            file_put_contents("$dir/vendor/library.php", "<?php\ndo_action( 'order_e2e_vendor' );\n");
            file_put_contents("$dir/src/z_require.php", "<?php\nrequire_once __DIR__ . '/../vendor/library.php';\n");
            file_put_contents("$dir/src/a_undeclared.php", <<<'EOD'
				<?php
				add_action( 'order_e2e_vendor', function (): void {}, 10, 0 );
				add_action( 'order_e2e_typo', function (): void {}, 10, 0 );
				EOD);
            file_put_contents("$dir/psalm.xml", <<<EOD
				<?xml version="1.0"?>
				<psalm xmlns="https://getpsalm.org/schema/config" resolveFromConfigFile="false">
					<projectFiles>
						<directory name="$dir/src" />
					</projectFiles>
					<plugins>
						<pluginClass class="PsalmWordPress\Plugin" />
					</plugins>
				</psalm>
				EOD);

            $expected = [
                'a_undeclared.php: HookNotFound: Hook "order_e2e_typo" not found',
                'a_undeclared.php: HookNotFound: Hook "order_e2e_vendor" not found',
            ];
            self::assertSame($expected, $this->runPsalm($dir, 1));
            self::assertSame($expected, $this->runPsalm($dir, 3));
        } finally {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST,
            );
            foreach ($files as $file) {
                $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
            }

            rmdir($dir);
        }
    }

    private function addSourceFile(string $name, string $code): string
    {
        $file_path = self::$src_dir_path . $name;
        $this->addFile($file_path, $code);

        return $file_path;
    }

    /**
     * @return list<string> the hook issues
     */
    private function runPsalm(string $dir, int $threads): array
    {
        $root = dirname(__DIR__, 2);
        $process = proc_open(
            [ PHP_BINARY, $root . '/vendor/bin/psalm', '-c', $dir . '/psalm.xml', '--no-cache', '--no-progress', '--output-format=json', '--threads=' . $threads ],
            [ 1 => [ 'pipe', 'w' ], 2 => [ 'file', $dir . '/stderr', 'w' ] ],
            $pipes,
            $root,
        );
        self::assertIsResource($process);
        $output = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        proc_close($process);

        $issues = json_decode($output, true);
        self::assertIsArray($issues, $output . file_get_contents($dir . '/stderr'));

        $hook_issues = [];
        foreach ($issues as $issue) {
            if (str_contains($issue['type'], 'Hook')) {
                $hook_issues[] = basename($issue['file_name']) . ': ' . $issue['type'] . ': ' . $issue['message'];
            }
        }

        sort($hook_issues);

        return $hook_issues;
    }
}
