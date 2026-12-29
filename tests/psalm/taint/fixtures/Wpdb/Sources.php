<?php // Every getter of WP_REST_Request is a taint source

namespace Wpdb\Sources;

// source get_param()
function from_param( \WP_REST_Request $r, \wpdb $wpdb ): void {
    $wpdb->query( 'SELECT ' . (string) $r->get_param( "a" ) ); // error: TaintedSql
}

// source get_params()
function from_params( \WP_REST_Request $r, \wpdb $wpdb ): void {
    $wpdb->query( 'SELECT ' . (string) $r->get_params()["a"] ); // error: TaintedSql
}

// source get_query_params()
function from_query_params( \WP_REST_Request $r, \wpdb $wpdb ): void {
    $wpdb->query( 'SELECT ' . (string) $r->get_query_params()["a"] ); // error: TaintedSql
}

// source get_body_params()
function from_body_params( \WP_REST_Request $r, \wpdb $wpdb ): void {
    $wpdb->query( 'SELECT ' . (string) $r->get_body_params()["a"] ); // error: TaintedSql
}

// source get_json_params()
function from_json_params( \WP_REST_Request $r, \wpdb $wpdb ): void {
    /** @var array<string, string> $json */
    $json = $r->get_json_params();
    $wpdb->query( 'SELECT ' . $json["a"] ); // error: TaintedSql
}

// source get_url_params()
function from_url_params( \WP_REST_Request $r, \wpdb $wpdb ): void {
    $wpdb->query( 'SELECT ' . (string) $r->get_url_params()["a"] ); // error: TaintedSql
}

// source get_header()
function from_header( \WP_REST_Request $r, \wpdb $wpdb ): void {
    $wpdb->query( 'SELECT ' . (string) $r->get_header( "a" ) ); // error: TaintedSql
}
