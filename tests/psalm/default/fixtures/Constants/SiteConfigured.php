<?php // Constants that a site configures are not known in conditions

namespace Constants\SiteConfigured;

use function Psalm\Testing\assertType;

// site configured constants in conditions
if ( WP_DEBUG ) {
	echo 'debug';
} else {
	echo 'no debug';
}

if ( SCRIPT_DEBUG ) {
	echo '.js';
} else {
	echo '.min.js';
}

if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
	echo 'ajax';
}

$debug = WP_DEBUG;
$script_debug = SCRIPT_DEBUG;
$doing_ajax = DOING_AJAX;
assertType( 'bool', $debug );
assertType( 'bool', $script_debug );
assertType( 'bool', $doing_ajax );
