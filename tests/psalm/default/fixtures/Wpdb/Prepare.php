<?php // wpdb::prepare() takes separate values or one array, and reports objects

namespace Wpdb\Prepare;

// prepare with separate values and with one array
function find( \wpdb $wpdb, string $table, ?string $name, int ...$ids ): void {
	$wpdb->prepare( "SELECT * FROM $table" );
	$wpdb->prepare( "SELECT * FROM $table WHERE a = %d AND b = %s AND c = %s", 1, 'x', $name );
	$wpdb->prepare( "SELECT * FROM $table WHERE a = %d AND b = %s AND c = %s", [ 1, 'x', $name ] );
	$wpdb->prepare( "SELECT * FROM $table WHERE a IN (%d, %d)", ...$ids );
}

// query with a prepared statement
function remove( \wpdb $wpdb, int $id ): void {
	$wpdb->query( $wpdb->prepare( 'DELETE FROM t WHERE a = %d', $id ) );
}

// prepare with an object as the query
function object_query( \wpdb $wpdb, \WP_Post $post ): void {
	$wpdb->prepare( $post, 1 ); // error: InvalidArgument "Argument 1 of wpdb::prepare"
}

// prepare with an object as a later value
function object_value( \wpdb $wpdb, \WP_Post $post ): void {
	$wpdb->prepare( 'SELECT * FROM t WHERE a = %d AND b = %s', 1, $post ); // error: InvalidArgument "Argument 3 of wpdb::prepare"
}

// get_results with an object as the query
function object_results( \wpdb $wpdb, \WP_Post $post ): void {
	$wpdb->get_results( $post ); // error: InvalidArgument "Argument 1 of wpdb::get_results"
}
