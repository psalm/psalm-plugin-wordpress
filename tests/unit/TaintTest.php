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

        $function = static fn(string $body): string => "function f( WP_REST_Request \$r, wpdb \$wpdb ): void { $body }";
        $sql = ['TaintedSql'];
        $archive = static fn(string $query): string => $function(
            "\$cats = (string) \$r->get_param( 'cats' ); \$wpdb->get_results( $query );",
        );

        yield 'CVE-2025-7670' => [
            $archive('"SELECT ID FROM $wpdb->posts WHERE ID IN (" . $cats . ")"'),
            $sql,
        ];
        yield 'CVE-2025-7670 prepared' => [
            $archive('$wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE ID IN (%s)", $cats )'),
            [],
        ];
        yield 'tainted query string through prepare()' => [
            $function('$wpdb->query( $wpdb->prepare( "SELECT * FROM t ORDER BY " . (string) $_GET["o"] . " LIMIT %d", 1 ) );'),
            $sql,
        ];
        yield 'prepare() calls are independent' => [
            $function('$wpdb->prepare( (string) $_GET["q"] ); $wpdb->query( $wpdb->prepare( "SELECT %d", 1 ) );'),
            [],
        ];

        $sources = [
            'get_param()' => '$r->get_param( "a" )',
            'get_params()' => '$r->get_params()["a"]',
            'get_query_params()' => '$r->get_query_params()["a"]',
            'get_body_params()' => '$r->get_body_params()["a"]',
            'get_json_params()' => '$r->get_json_params()["a"]',
            'get_url_params()' => '$r->get_url_params()["a"]',
            'get_header()' => '$r->get_header( "a" )',
        ];
        foreach ($sources as $name => $source) {
            yield "source $name" => [$function("\$wpdb->query( 'SELECT ' . (string) $source );"), $sql];
        }

        foreach (['query', 'get_results', 'get_row', 'get_var', 'get_col'] as $sink) {
            yield "sink $sink()" => [$function("\$wpdb->$sink( (string) \$_GET['q'] );"), $sql];
        }

        $name = '$name = sanitize_text_field( (string) $r->get_param( "name" ) );';
        yield 'sanitize_text_field() inside quotes in a query' => [
            $function($name . ' $wpdb->query( "SELECT * FROM t WHERE a = \'" . $name . "\'" );'),
            $sql,
        ];
        yield 'sanitize_text_field() through prepare()' => [
            $function($name . ' $wpdb->query( $wpdb->prepare( "SELECT * FROM t WHERE a = %s", $name ) );'),
            [],
        ];
        yield 'quoted esc_sql()' => [
            $function(<<<'PHP'
                $wpdb->query( "SELECT * FROM t WHERE a = '" . (string) esc_sql( (string) $_GET["a"] ) . "'" );
                $wpdb->query( "SELECT * FROM t WHERE a IN ('" . implode( "','", (array) esc_sql( (array) $_GET["b"] ) ) . "')" );
                PHP),
            [],
        ];
        yield 'wp_unslash() keeps the taint' => [
            $function('$wpdb->query( "SELECT * FROM t WHERE a = \'" . (string) wp_unslash( $_GET["a"] ) . "\'" );'),
            $sql,
        ];
        yield 'esc_sql() keeps the other taints' => [
            'echo (string) esc_sql( (string) $_GET["a"] );',
            ['TaintedHtml', 'TaintedTextWithQuotes'],
        ];
        yield 'insert(), update() and delete()' => [
            $function(<<<'PHP'
                $data = [ 'a' => (string) $_GET['a'] ];
                $wpdb->insert( 't', $data );
                $wpdb->update( 't', $data, $data );
                $wpdb->delete( 't', $data );
                PHP),
            [],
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
        yield 'request' => [
            'code' => '<?php
                /** @param WP_REST_Request<array{id: int}> $r */
                function f( WP_REST_Request $r ): void {
                    $param = $r->get_param( "id" );
                    $offset = $r["id"];
                    $params = $r->get_params();
                    $url = $r->get_url_params();
                    $json = $r->get_json_params();
                    if ( null === $json || is_scalar( $json ) ) {
                        return;
                    }
                    $header = $r->get_header( "a" );
                    /** @psalm-check-type-exact $param = int|null */
                    /** @psalm-check-type-exact $offset = int|null */
                    /** @psalm-check-type-exact $params = array{id: int} */
                    /** @psalm-check-type-exact $url = array<string, mixed> */
                    /** @psalm-check-type-exact $json = array<array-key, mixed> */
                    /** @psalm-check-type-exact $header = null|string */
                }
                $new = new WP_REST_Request();',
            'assertions' => ['$new===' => 'WP_REST_Request<array<string, mixed>>'],
        ];
        yield 'numbers can be escaped' => [
            'code' => '<?php
                function f( WP_Post $post, float $price ): string {
                    return esc_attr( $post->ID ) . esc_html( $price ) . esc_js( $post->ID ) . esc_textarea( $price );
                }',
        ];
        yield 'wpdb and esc_sql()' => [
            'code' => '<?php
                $wpdb = new wpdb( "", "", "", "" );
                $query = $wpdb->query( "SELECT 1" );
                $var = $wpdb->get_var();
                $col = $wpdb->get_col();
                $escaped = esc_sql( "a" );
                $escaped_list = esc_sql( [ 1 => "a" ] );',
            'assertions' => [
                '$query===' => 'bool|int',
                '$var===' => 'non-empty-string|null',
                '$col===' => 'list<non-empty-string|null>',
                '$escaped===' => 'string',
                '$escaped_list===' => 'array<1, string>',
            ],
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
