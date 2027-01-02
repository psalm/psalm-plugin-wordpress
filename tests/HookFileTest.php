<?php

namespace Psalm\WordPressPlugin\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psalm\Config;
use Psalm\Internal\Analyzer\ProjectAnalyzer;
use Psalm\Internal\Provider\FileProvider;
use Psalm\Internal\Provider\Providers;
use Psalm\WordPressPlugin\Hooks\HookFile;
use Psalm\WordPressPlugin\Hooks\HookKind;
use Psalm\WordPressPlugin\Hooks\HookRegistry;

#[CoversClass(HookFile::class)]
final class HookFileTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = (string) tempnam(sys_get_temp_dir(), 'psalm-wp-hooks');
        HookRegistry::reset();
        // Psalm needs it to parse a type
        $config = Config::loadFromXML(dirname(__DIR__), '<?xml version="1.0"?><psalm xmlns="https://getpsalm.org/schema/config" />');
        new ProjectAnalyzer($config, new Providers(new FileProvider()));
    }

    protected function tearDown(): void
    {
        unlink($this->file);
        HookRegistry::reset();
    }

    #[Test]
    #[DataProvider('provideBrokenFiles')]
    public function broken_file_stops_the_run(string $json, string $message): void
    {
        $this->expectExceptionMessage("Invalid hook file \"$this->file\": $message");
        $this->load($json);
    }

    /** @return iterable<string, array{string, string}> */
    public static function provideBrokenFiles(): iterable
    {
        yield 'no JSON' => ['<?php', 'Syntax error'];
        yield 'JSON of something else' => ['{"name": "acme/shop"}', 'it has no list of "hooks"'];
        yield 'no array' => ['"hooks"', 'it has no list of "hooks"'];
        yield 'incomplete hook' => [
            '{"hooks": [{"name": "acme_paid", "type": "action", "args": 0, "doc": {"tags": []}}, {"name": "acme_sent"}]}',
            'hooks[1] needs "name", "type", "args" and "doc" with "tags"',
        ];
    }

    #[Test]
    public function missing_or_broken_type_is_mixed(): void
    {
        $this->load(<<<'EOD'
            {"hooks": [{"name": "acme_paid", "type": "action", "args": 3, "doc": {"tags": [
                {"name": "param", "content": ""},
                {"name": "param", "content": "", "types": ["array{"]},
                {"name": "param", "content": "", "types": ["int"]}
            ]}}]}
            EOD);

        self::assertSame(['mixed', 'mixed', 'int'], array_map(strval(...), HookRegistry::find('acme_paid', HookKind::Action)->types ?? []));
    }

    #[Test]
    public function first_since_tag_is_the_version_of_a_hook(): void
    {
        file_put_contents($this->file, <<<'EOD'
            {"hooks": [
                {"name": "acme_paid", "aliases": ["acme_sent"], "doc": {"tags": [
                    {"name": "param", "content": "The order."},
                    {"name": "since", "content": "5.9.1"},
                    {"name": "since", "content": "6.5.0", "description": "Added the order."}
                ]}},
                {"name": "acme_site", "doc": {"tags": [{"name": "since", "content": "MU (3.0.0)"}]}},
                {"name": "acme_undated", "doc": {"tags": []}}
            ]}
            EOD);

        self::assertSame(['acme_paid' => '5.9', 'acme_sent' => '5.9', 'acme_site' => '3.0'], HookFile::getVersions($this->file));
    }

    private function load(string $json): void
    {
        file_put_contents($this->file, $json);
        HookFile::load($this->file);
    }
}
