<?php

namespace Psalm\WordPressPlugin\Tests;

use Psalm\WordPressPlugin\Plugin;

/**
 * Runs Psalm in a process of its own on the files that a test writes to a temporary directory.
 */
trait RunsPsalm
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

    private function write(string $name, string $code): void
    {
        file_put_contents("$this->dir/$name", $code);
    }

    /**
     * Analyzes the src directory, or one path, with the plugin.
     *
     * @return list<array{file: string, line: int, type: string, message: string}>
     */
    private function getPsalmIssues(
        int $threads,
        ?string $stubFile = null,
        string $pluginConfig = '',
        ?string $plugins = null,
        string $attributes = '',
        string $elements = '',
        bool $useCache = false,
        ?string $path = null,
    ): array {
        $stubs = $stubFile === null ? '' : "<stubs><file name=\"$stubFile\" /></stubs>";
        $plugins ??= sprintf('<pluginClass class="%s">%s</pluginClass>', Plugin::class, $pluginConfig);
        if (!is_file("$this->dir/src/empty.php")) {
            $this->write('src/empty.php', "<?php\n");
        }

        $this->write('psalm.xml', <<<EOD
            <?xml version="1.0"?>
            <psalm xmlns="https://getpsalm.org/schema/config" resolveFromConfigFile="false" cacheDirectory="$this->dir/cache" $attributes>
                <projectFiles>
                    <directory name="$this->dir/src" />
                </projectFiles>
                $stubs
                $elements
                <plugins>
                    $plugins
                </plugins>
            </psalm>
            EOD);

        $root = dirname(__DIR__);
        $process = proc_open(
            [PHP_BINARY, $root . '/vendor/bin/psalm', '-c', $this->dir . '/psalm.xml', ...($useCache ? [] : ['--no-cache']), '--no-progress', '--output-format=json', '--threads=' . $threads, ...($path === null ? [] : ["$this->dir/$path"])],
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

        return array_map(static fn(array $issue): array => [
            'file' => basename($issue['file_name']),
            'line' => $issue['line_from'],
            'type' => $issue['type'],
            'message' => $issue['message'],
        ], $issues);
    }
}
