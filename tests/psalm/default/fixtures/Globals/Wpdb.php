<?php // The global $wpdb is a wpdb, and its state is forgotten after a query

namespace Globals\Wpdb;

// method call on global $wpdb
function run_query(): void {
	global $wpdb;
	$wpdb->query( 'SELECT 1' );
}

// wpdb->last_error is forgotten after the next query
function run_queries(): void {
	global $wpdb;
	$wpdb->query( 'A' );
	if ( $wpdb->last_error ) {
		return;
	}
	$wpdb->query( 'B' );
	if ( $wpdb->last_error ) {
		return;
	}
}

// an assigned wpdb->last_error is forgotten after a query
function read_rows(): void {
	global $wpdb;
	$wpdb->last_error = '';
	$wpdb->num_queries = 0;
	$wpdb->get_results( 'B' );
	if ( $wpdb->last_error ) {
		return;
	}
	if ( $wpdb->num_queries === 0 ) {
		return;
	}
}

// unknown method on global $wpdb
function unknown_method(): void {
	global $wpdb;
	$wpdb->no_such_method(); // error: UndefinedMethod "wpdb::no_such_method"
}

// inline @var wins over the type of the global
function numeric_version(): int {
	/** @var int $wp_version */
	global $wp_version;
	return $wp_version;
}
