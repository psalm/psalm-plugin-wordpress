<?php

namespace Psalm\WordPressPlugin\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psalm\Codebase;
use Psalm\CodeLocation;
use Psalm\CodeLocation\Raw;
use Psalm\Issue\CodeIssue;
use Psalm\Issue\InvalidDocblock;
use Psalm\Issue\MissingDocblockType;
use Psalm\Issue\PossiblyInvalidDocblockTag;
use Psalm\Issue\UndefinedDocblockClass;
use Psalm\Plugin\EventHandler\Event\BeforeAddIssueEvent;
use Psalm\WordPressPlugin\Handler\StubDocblockHandler;

#[CoversClass(StubDocblockHandler::class)]
final class StubDocblockHandlerTest extends TestCase
{
    /**
     * @var array<string, true>
     */
    private array $stubFiles;

    protected function setUp(): void
    {
        $this->stubFiles = StubDocblockHandler::$stubFiles;
        StubDocblockHandler::$stubFiles = ['/vendor/stubs.php' => true];
    }

    protected function tearDown(): void
    {
        StubDocblockHandler::$stubFiles = $this->stubFiles;
    }

    /**
     * @return iterable<string, array{class-string<InvalidDocblock|MissingDocblockType|PossiblyInvalidDocblockTag>}>
     */
    public static function docblockIssues(): iterable
    {
        yield 'invalid docblock' => [InvalidDocblock::class];
        yield 'missing docblock type' => [MissingDocblockType::class];
        yield 'possibly invalid docblock tag' => [PossiblyInvalidDocblockTag::class];
    }

    /**
     * @param class-string<InvalidDocblock|MissingDocblockType|PossiblyInvalidDocblockTag> $class
     */
    #[Test]
    #[DataProvider('docblockIssues')]
    public function drops_docblock_issues_of_the_stubs_only(string $class): void
    {
        self::assertFalse($this->handle(new $class('message', $this->location('/vendor/stubs.php'))));
        self::assertNull($this->handle(new $class('message', $this->location('/project/plugin.php'))));
    }

    #[Test]
    public function keeps_other_issues_of_the_stubs(): void
    {
        self::assertNull($this->handle(new UndefinedDocblockClass('message', $this->location('/vendor/stubs.php'), 'Foo')));
    }

    private function location(string $path): CodeLocation
    {
        return new Raw('<?php', $path, basename($path), 0, 5);
    }

    private function handle(CodeIssue $issue): ?bool
    {
        // the handler does not use the codebase, and building one needs a whole project
        $codebase = (new \ReflectionClass(Codebase::class))->newInstanceWithoutConstructor();

        return StubDocblockHandler::beforeAddIssue(new BeforeAddIssueEvent($issue, false, $codebase));
    }
}
