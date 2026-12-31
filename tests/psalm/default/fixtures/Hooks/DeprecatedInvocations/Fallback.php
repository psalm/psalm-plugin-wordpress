<?php // do_action() and apply_filters() are the fallback for a WordPress version without the *_deprecated() functions

namespace Hooks\DeprecatedInvocations\Fallback;

function options( string $options ): string {
	if ( function_exists( 'apply_filters_deprecated' ) ) {
		$options = (string) apply_filters_deprecated( 'invocations_fallback_options', array( $options ), '5.0', 'invocations_fallback_all' );
	} else {
		$options = (string) apply_filters( 'invocations_fallback_options', $options );
	}

	return $options;
}

if ( function_exists( 'do_action_deprecated' ) ) {
	do_action_deprecated( 'invocations_fallback_saved', array( 1 ), '5.0' );
} else {
	do_action( 'invocations_fallback_saved', 1 );
}

add_filter( 'invocations_fallback_options', fn( string $options ): string => $options ); // error: DeprecatedHook "Hook "invocations_fallback_options" is deprecated"
add_action( 'invocations_fallback_saved', function ( int $id ): void {} ); // error: DeprecatedHook "Hook "invocations_fallback_saved" is deprecated"
