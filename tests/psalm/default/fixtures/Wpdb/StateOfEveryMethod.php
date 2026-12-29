<?php // Any method of wpdb can change its state

namespace Wpdb\StateOfEveryMethod;

// get_col_charset() runs a query
function charset( \wpdb $wpdb ): void {
	if ( $wpdb->last_error ) {
		return;
	}
	$wpdb->get_col_charset( 't', 'a' );
	if ( $wpdb->last_error ) {
		return;
	}
}

// hide_errors() changes show_errors
function errors( \wpdb $wpdb ): void {
	if ( ! $wpdb->show_errors ) {
		return;
	}
	$wpdb->hide_errors();
	if ( $wpdb->show_errors ) {
		return;
	}
}
