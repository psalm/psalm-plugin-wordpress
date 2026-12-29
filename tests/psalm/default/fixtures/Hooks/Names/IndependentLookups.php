<?php // Checking one hook call does not change what the next one finds

namespace Hooks\Names\IndependentLookups;

function publish( string $block, string $type ): string {
	do_action( "independent_lookups_{$block}", 1 );
	/** @param string $content The content. */
	return apply_filters( "independent_lookups_{$type}_content", 'a' );
}

// the same name matches a filter and an action
add_filter( 'independent_lookups_post_content', fn( string $content ): string => $content );
add_action( 'independent_lookups_post_content', function (): void {} );

// a name with a variable is not a pattern for the names after it
foreach ( [ 'post', 'page' ] as $type ) {
	add_filter( 'independent_lookups_' . $type . '_content', fn( string $content ): string => $content );
}
