<?php // A global that is not set in an early hook can be checked

namespace Globals\EarlyHooks;

// plugins_loaded runs before WordPress creates the main query
function has_query(): bool {
	global $wp_query;
	if ( ! isset( $wp_query ) ) {
		return false;
	}
	return true;
}

// a must-use plugin loads before $pagenow is set
function page(): string {
	global $pagenow;
	return is_string( $pagenow ) ? $pagenow : '';
}
