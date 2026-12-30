<?php // "{$old_status}_to_{$new_status}" of the core takes only the statuses of the core for sure

namespace Hooks\Names\PostStatusPattern;

add_action( 'draft_to_publish', function ( \WP_Post $post ): void {} );
add_action( 'draft_to_publish', function ( int $id ): void {} ); // error: InvalidArgument "Argument 2 of add_action expects callable[impure](WP_Post), but Closure[pure](int):void provided"
add_action( 'new_to_auto-draft', function ( int $id ): void {} ); // error: InvalidArgument "Argument 2 of add_action expects callable[impure](WP_Post), but Closure[pure](int):void provided"

// only the statuses tell a transition of a post, not the form of a dynamic name
function listen( string $from, string $to ): void {
	add_action( "{$from}_to_{$to}", function ( int $id ): void {} );
}

function listen_with_the_names_of_the_core( string $old_status, string $new_status ): void {
	add_action( "{$old_status}_to_{$new_status}", function ( int $id ): void {} );
}

// no post changes to "new"
add_action( 'draft_to_new', function ( int $id ): void {} );

// a custom status, or a hook of another plugin
add_action( 'post_status_pattern_to_publish', function ( int $id ): void {} );
add_action( 'woocommerce_add_to_cart', function ( string $key, int $id ): void {}, 10, 2 );
add_action( 'woocommerce_order_status_post_status_to_pattern', function ( int $id ): void {} );
