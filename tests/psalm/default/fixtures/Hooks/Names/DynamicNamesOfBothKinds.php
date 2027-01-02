<?php // The variable part of a dynamic name has another name where the filter is fired

namespace Hooks\Names\DynamicNamesOfBothKinds;

function panels( string $slot, string $area ): void {
	/** @param int $id */
	do_action( "both_dynamic_{$slot}", 1 );
	/** @param string $html */
	apply_filters( "both_dynamic_{$area}", 'a' );
	/** @param int $id */
	do_action( "one_dynamic_{$slot}", 1 );
}

function listen( string $slot, string $area, string $location ): void {
	add_filter( "both_dynamic_{$slot}", fn( string $html ): string => $html );
	add_filter( "both_dynamic_{$slot}", fn( $html ): string => str_replace( 'a', 'b', $html ) );
	add_filter( "both_dynamic_{$slot}", fn( array $html ): array => $html ); // error: InvalidArgument "expects callable[impure](string):string"
	add_filter( "both_dynamic_{$location}", fn( string $html ): string => $html );
	add_filter( "both_dynamic_{$location}", fn( array $html ): array => $html ); // error: InvalidArgument "expects callable[impure](string):string"
	add_action( "both_dynamic_{$location}", function ( array $id ): void {} ); // error: InvalidArgument "expects callable[impure](int)"
	// only an action can have this name
	add_filter( "one_dynamic_{$slot}", function ( $id ): void { echo $id + 1; } );
	add_filter( "one_dynamic_{$slot}", fn( array $id ): array => $id ); // error: InvalidArgument "expects callable[impure](int)"
	add_filter( "both_dynamic_{$area}", fn( array $html ): array => $html ); // error: InvalidArgument "expects callable[impure](string):string"
	add_action( "both_dynamic_{$slot}", function ( array $id ): void {} ); // error: InvalidArgument "expects callable[impure](int)"
}

// the core has this action, and a filter pre_{$field} that matches its name
add_filter( 'pre_get_posts', function ( $query ) {
	$query->set( 'posts_per_page', 5 );
	return $query;
} );
add_filter( 'pre_get_posts', fn( array $query ): array => $query ); // error: InvalidArgument "expects callable[impure](WP_Query"
