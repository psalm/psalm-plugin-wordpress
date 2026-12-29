<?php // wpdb::prepare() makes the values safe, not the query string

namespace Wpdb\Prepare;

// tainted query string through prepare()
function query_string( \wpdb $wpdb ): void {
    /** @var string $order */
    $order = $_GET["o"];
    $wpdb->query( $wpdb->prepare( "SELECT * FROM t ORDER BY " . $order . " LIMIT %d", 1 ) ); // error: TaintedSql
}

// prepare() calls are independent
function independent( \wpdb $wpdb ): void {
    /** @var string $query */
    $query = $_GET["q"];
    $wpdb->prepare( $query );
    $wpdb->query( $wpdb->prepare( "SELECT %d", 1 ) );
}

// sanitize_text_field() inside quotes in a query
function quoted( \WP_REST_Request $r, \wpdb $wpdb ): void {
    $name = sanitize_text_field( (string) $r->get_param( "name" ) );
    $wpdb->query( "SELECT * FROM t WHERE a = '" . $name . "'" ); // error: TaintedSql
}

// sanitize_text_field() through prepare()
function prepared( \WP_REST_Request $r, \wpdb $wpdb ): void {
    $name = sanitize_text_field( (string) $r->get_param( "name" ) );
    $wpdb->query( $wpdb->prepare( "SELECT * FROM t WHERE a = %s", $name ) );
}
