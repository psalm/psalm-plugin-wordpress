<?php // "{$old_status}_to_{$new_status}" of the core says nothing about the arguments, only its names in full do

namespace Hooks\Names\PostStatusPattern;

add_action( 'draft_to_publish', function ( \WP_Post $post ): void {} );
add_action( 'draft_to_publish', function ( int $id ): void {} ); // error: InvalidArgument "Argument 2 of add_action expects callable[impure](WP_Post), but Closure[pure](int):void provided"

// a hook of another plugin and one for a custom status have the same form
add_action( 'woocommerce_add_to_cart', function ( string $key, int $id ): void {}, 10, 2 );
add_action( 'post_status_pattern_to_publish', function ( int $id ): void {} );

function listen( string $old_status, string $new_status ): void {
	add_action( "{$old_status}_to_{$new_status}", function ( int $id ): void {} );
}
