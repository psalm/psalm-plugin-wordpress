<?php // wpdb::get_var() without a query keeps last_result

namespace Wpdb\CachedResult;

function count_cached( \wpdb $wpdb ): int {
	if ( $wpdb->last_result === null ) {
		return 0;
	}
	$wpdb->get_var();
	return count( $wpdb->last_result );
}
