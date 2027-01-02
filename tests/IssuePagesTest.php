<?php

namespace Psalm\WordPressPlugin\Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Psalm links each issue of the plugin to its page in docs/issues/.
 */
#[CoversNothing]
final class IssuePagesTest extends TestCase
{
    use RunsPsalm;

    private const DIRECTORY = __DIR__ . '/../docs/issues/';

    #[Test]
    public function every_issue_has_a_page_a_link_and_a_row_in_the_index(): void
    {
        $issues = self::getNames(__DIR__ . '/../src/Issue/*.php');
        self::assertNotEmpty($issues);
        self::assertSame($issues, self::getIssuesWithPage(), 'docs/issues/ needs one page for each class in src/Issue/');

        preg_match_all('/^\| \[`(\w+)`]\(\1\.md\) \| .+ \|$/m', self::read('index'), $rows);
        self::assertSame($issues, $rows[1], 'The table in docs/issues/index.md needs one row for each class in src/Issue/, sorted by name');

        foreach ($issues as $issue) {
            self::assertSame(
                "https://psalm.github.io/psalm-plugin-wordpress/issues/$issue/",
                constant("Psalm\\WordPressPlugin\\Issue\\$issue::DOCUMENTATION_URL"),
                "$issue::DOCUMENTATION_URL is not the URL of docs/issues/$issue.md",
            );
        }
    }

    #[Test]
    public function psalm_reports_exactly_what_the_examples_say(): void
    {
        $this->write('shop.php', "<?php\n/*\nPlugin Name: Shop\nRequires at least: 6.3\n*/\n");
        $expected = [];
        foreach ([...self::getIssuesWithPage(), 'index'] as $page) {
            $issues_of_blocks = [];
            $text = self::read($page);
            preg_match_all('/```php\n(.*?)```/s', $text, $blocks, PREG_OFFSET_CAPTURE);
            foreach ($blocks[1] as [$code, $offset]) {
                // the empty lines keep the line numbers of the page
                $line = substr_count($text, "\n", 0, $offset);
                $code = '<?php' . str_repeat("\n", $line) . $code;
                $file = "$page.md-$line.php";
                $this->write("src/$file", $code);
                $issues_of_blocks[] = self::getExpectedIssues($file, $code);
            }

            if ($page !== 'index') {
                self::assertContains([], $issues_of_blocks, "docs/issues/$page.md has no example without an issue");
                self::assertNotEmpty(preg_grep("/ $page: /", array_merge(...$issues_of_blocks)), "docs/issues/$page.md has no example with a $page");
            }

            array_push($expected, ...array_merge(...$issues_of_blocks));
        }

        $actual = array_map(
            static fn(array $issue): string => "$issue[file]:$issue[line] $issue[type]: $issue[message]",
            $this->getPsalmIssues(1, attributes: 'errorLevel="1" findUnusedPsalmSuppress="true" allFunctionsGlobal="true"'),
        );
        sort($expected);
        sort($actual);

        self::assertSame(implode("\n", $expected), implode("\n", $actual), 'Psalm does not report what the comments in docs/issues/ say. "Page.md-9.php:12" is line 12 of Page.md');
    }

    /**
     * Reads the comments "// Issue: message", which belong to the first line of code after them. The next "//" lines
     * continue the message.
     *
     * @return list<string>
     */
    private static function getExpectedIssues(string $file, string $code): array
    {
        $issues = [];
        $pending = [];
        foreach (\PhpToken::tokenize($code) as $token) {
            if ($token->is(T_COMMENT) && str_starts_with($token->text, '//')) {
                if (preg_match('~^// [A-Z]\w+: ~', $token->text) === 1) {
                    $pending[$token->line] = substr($token->text, 3);
                } elseif ($pending !== []) {
                    $pending[array_key_last($pending)] .= substr($token->text, 2);
                }
            } elseif (! $token->isIgnorable()) {
                foreach ($pending as $issue) {
                    $issues[] = "$file:$token->line $issue";
                }

                $pending = [];
            }
        }

        self::assertSame([], $pending, "$file:" . array_key_first($pending) . ' expects an issue, but there is no code after it');

        return $issues;
    }

    /** @return list<string> */
    private static function getIssuesWithPage(): array
    {
        return array_values(array_diff(self::getNames(self::DIRECTORY . '*.md'), ['index']));
    }

    /** @return list<string> the names of the files without their extension */
    private static function getNames(string $pattern): array
    {
        return array_map(static fn(string $file): string => pathinfo($file, PATHINFO_FILENAME), glob($pattern) ?: []);
    }

    private static function read(string $page): string
    {
        return str_replace("\r\n", "\n", (string) file_get_contents(self::DIRECTORY . $page . '.md'));
    }
}
