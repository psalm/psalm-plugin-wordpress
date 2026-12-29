<?php

namespace PsalmWordPress\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use Psalm\Context;
use Psalm\IssueBuffer;
use Psalm\Tests\Traits\InvalidCodeAnalysisTestTrait;
use Psalm\Tests\Traits\ValidCodeAnalysisTestTrait;

class TaintTest extends BaseTestCase
{
    use InvalidCodeAnalysisTestTrait;
    use ValidCodeAnalysisTestTrait;

    /**
     * The other issues of the snippets don't matter here.
     *
     * @param list<string> $expected
     */
    #[DataProvider('provideTaintedCode')]
    public function testTaints(string $code, array $expected): void
    {
        $this->testConfig->throw_exception = false;
        $this->project_analyzer->trackTaintedInputs();
        $this->addFile('somefile.php', '<?php ' . $code);
        $this->analyzeFile('somefile.php', new Context());
        $this->project_analyzer->getCodebase()->taint_flow_graph?->connectSinksAndSources(
            $this->project_analyzer->getCodebase()->progress,
        );

        $types = array_column(array_merge(...array_values(IssueBuffer::getIssuesData())), 'type');
        $types = array_values(array_unique(array_filter($types, static fn(string $type): bool => str_starts_with($type, 'Tainted'))));
        sort($types);
        self::assertSame($expected, $types);
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function provideTaintedCode(): iterable
    {
        $cve = static fn(string $escape): string => <<<PHP
            class EuroFxRef {
                public function __construct() {
                    add_shortcode( 'currency', array( \$this, 'currency_shortcode' ) );
                }
                public function currency_shortcode( \$atts ) {
                    extract( shortcode_atts( array( 'append' => '&nbsp;*' ), \$atts, 'currency' ) );
                    $escape
                    return sprintf( '<span class="eurofxref-append-string">%s</span>', \$append );
                }
            }
            PHP;
        $printed = ['TaintedHtml', 'TaintedTextWithQuotes'];

        yield 'CVE-2025-6257' => [$cve(''), $printed];
        yield 'CVE-2025-6257 fixed' => [$cve('$append = esc_html( $append );'), []];
        yield 'function name' => [
            'function f( array $atts ): string { return (string) $atts["x"]; } add_shortcode( "f", "f" );',
            $printed,
        ];
        yield 'static method' => [
            'class Foo { public static function f( array $atts ): string { return (string) $atts["x"]; } }
            add_shortcode( "f", [ Foo::class, "f" ] );',
            $printed,
        ];
        yield 'closure' => [
            'add_shortcode( "f", fn( array $atts ): string => (string) $atts["x"] );',
            $printed,
        ];
        yield 'printed content' => [
            'add_shortcode( "f", fn( array $atts, string $content ): string => "<b>" . $content . "</b>" );',
            [],
        ];
        yield 'included content' => [
            'add_shortcode( "f", function ( array $atts, string $content ): string { include $content; return ""; } );',
            ['TaintedInclude'],
        ];
        yield 'shortcode_atts() without extract()' => [
            'add_shortcode( "f", fn( array $atts ): string => (string) shortcode_atts( [ "x" => "" ], $atts )["x"] );',
            $printed,
        ];
        yield 'unresolvable callback' => [
            'function f( callable $c, array $args ): void { add_shortcode( "f", $c ); add_shortcode( ...$args ); }
            add_shortcode( "f", "not_a_function" );',
            [],
        ];
        yield 'wp_kses_post() printed' => ['echo wp_kses_post( (string) $_GET["u"] );', []];
        yield 'esc_url() keeps ssrf' => [
            'echo file_get_contents( esc_url( (string) $_GET["u"] ) );',
            ['TaintedFile', 'TaintedSSRF'],
        ];
        yield 'sanitize_text_field() keeps quotes' => [
            'echo sanitize_text_field( (string) $_GET["u"] );',
            ['TaintedTextWithQuotes'],
        ];
    }

    /**
     * The stub replaces the declarations of wordpress-stubs, so their types must stay.
     */
    public static function providerValidCodeParse(): iterable
    {
        yield 'return types' => [
            'code' => '<?php
                $html = esc_html( "a" );
                $atts = shortcode_atts( [ "k" => 1 ], [] );',
            'assertions' => ['$html===' => 'string', '$atts===' => 'array{k: mixed, ...<array-key, mixed>}'],
        ];
        yield 'optional key' => [
            'code' => '<?php
                /** @param array{x?: string} $pairs */
                function f( array $pairs ): void {
                    $atts = shortcode_atts( $pairs, [] );
                    /** @psalm-check-type-exact $atts = array{x?: mixed, ...<array-key, mixed>} */
                    if ( $atts ) {}
                }',
        ];
    }

    public static function providerInvalidCodeParse(): iterable
    {
        yield 'parameter type' => [
            'code' => '<?php esc_html( [] );',
            'error_message' => 'InvalidArgument',
        ];
    }
}
