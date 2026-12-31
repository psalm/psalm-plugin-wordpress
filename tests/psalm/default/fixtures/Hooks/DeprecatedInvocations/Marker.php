<?php // A project that calls _deprecated_hook() tells the users of the old hook already, so it can fire the hook

namespace Hooks\DeprecatedInvocations\Marker;

function label( string $label ): string {
	if ( has_filter( 'invocations_marker_label' ) ) {
		_deprecated_hook( 'invocations_marker_label', '2.0', 'invocations_marker_title' );
		$label = (string) apply_filters( 'invocations_marker_label', $label );
	}

	return $label;
}

// a function of the project
function shop_deprecated_hook( string $hook, string $version ): void {
	error_log( $hook . ' is deprecated since ' . $version );
}

do_action_ref_array( 'invocations_marker_paid', [ 1 ] );
shop_deprecated_hook( 'invocations_marker_paid', '2.0' );

// the notice is for these
add_filter( 'invocations_marker_label', fn( string $label ): string => $label ); // error: DeprecatedHook "Hook "invocations_marker_label" is deprecated"
add_action( 'invocations_marker_paid', function ( int $id ): void {} ); // error: DeprecatedHook "Hook "invocations_marker_paid" is deprecated"
