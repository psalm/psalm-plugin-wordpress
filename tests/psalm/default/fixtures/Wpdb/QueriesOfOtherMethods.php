<?php // wpdb::get_col_charset() runs a query, hide_errors() does not

namespace Wpdb\QueriesOfOtherMethods;

// last_error is forgotten
function charset( \wpdb $wpdb ): void {
	if ( $wpdb->last_error ) {
		return;
	}
	$wpdb->get_col_charset( 't', 'a' );
	if ( $wpdb->last_error ) {
		return;
	}
}

// last_result is still not empty
function first( \wpdb $wpdb ): ?\stdClass {
	if ( $wpdb->last_result === null || $wpdb->last_result === [] ) {
		return null;
	}
	$wpdb->hide_errors();
	return reset( $wpdb->last_result );
}
