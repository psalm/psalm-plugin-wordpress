<?php // The taint stub replaces declarations of wordpress-stubs and keeps their types

namespace Stubs\TaintStubTypes;

use function Psalm\Testing\assertType;

// return types
$html = esc_html( "a" );
$atts = shortcode_atts( [ "k" => 1 ], [] );
assertType( 'string', $html );
assertType( 'array{k: mixed}', $atts );

// optional key
/** @param array{x?: string} $pairs */
function optional_key( array $pairs ): void {
	$atts = shortcode_atts( $pairs, [] );
	assertType( 'array{x?: mixed}', $atts );
	if ( $atts ) {}
}

// request
/** @param \WP_REST_Request<array{id: int}> $r */
function request( \WP_REST_Request $r ): void {
	$param = $r->get_param( "id" );
	$offset = $r["id"];
	$params = $r->get_params();
	$url = $r->get_url_params();
	$json = $r->get_json_params();
	if ( null === $json || is_scalar( $json ) ) {
		return;
	}
	$header = $r->get_header( "a" );
	assertType( 'int|null', $param );
	assertType( 'int|null', $offset );
	assertType( 'array{id: int}', $params );
	assertType( 'array<string, mixed>', $url );
	assertType( 'array<array-key, mixed>', $json );
	assertType( 'null|string', $header );
}

$new = new \WP_REST_Request();
assertType( '\WP_REST_Request<array<string, mixed>>', $new );

// numbers can be escaped
function numbers( \WP_Post $post, float $price ): string {
	return esc_attr( $post->ID ) . esc_html( $price ) . esc_js( $post->ID ) . esc_textarea( $price );
}

// wpdb and esc_sql()
$wpdb = new \wpdb( "", "", "", "" );
$query = $wpdb->query( "SELECT 1" );
$escaped = esc_sql( "a" );
$escaped_list = esc_sql( [ 1 => "a" ] );
assertType( 'bool|int', $query );
assertType( 'string', $escaped );
assertType( 'array<1, string>', $escaped_list );

// esc_sql() escapes every scalar, also the ones of an array
$escaped_int = esc_sql( 5 );
$escaped_float = esc_sql( 1.5 );
$escaped_bool = esc_sql( true );
$escaped_ids = esc_sql( [ 'a' => 5 ] );
assertType( 'string', $escaped_int );
assertType( 'string', $escaped_float );
assertType( 'string', $escaped_bool );
assertType( "array<'a', string>", $escaped_ids );
esc_sql( new \stdClass() ); // error: InvalidArgument "Argument 1 of esc_sql"
esc_sql( null ); // error: NullArgument "Argument 1 of esc_sql"

// true allows an element without attributes
$kses = wp_kses( 'a', [ 'br' => true, 'a' => [ 'href' => true ] ] );
assertType( 'string', $kses );
wp_kses( 'a', 'post' );
wp_kses( 'a', [ 'br' => 5 ] ); // error: InvalidArgument "Argument 2 of wp_kses"

// parameter type
esc_html( [] ); // error: InvalidArgument "Argument 1 of esc_html expects null|scalar"
