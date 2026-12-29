<?php // WP_DEBUG_LOG in a condition is not a risky comparison

namespace Constants\DebugLog;

if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
	echo 'logging';
}
