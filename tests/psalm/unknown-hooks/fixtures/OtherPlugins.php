<?php // The hooks of other plugins are not reported, even if only the prefix differs from a known one

add_action( 'bp_template_redirect', function (): void {} );
add_action( 'bp_head', function (): void {} );
add_action( 'gp_footer', function (): void {} );
add_action( 'bbp_init', function (): void {} );
add_filter( 'woocommerce_product_get_price', fn( string $price ): string => $price );
remove_action( 'woocommerce_before_main_content', 'other_plugins_wrapper' );
has_filter( 'wpseo_title' );
did_action( 'elementor/loaded' );

add_filter( 'save_post', fn( int $id ): int => $id );
did_filter( 'save_post' ); // error: HookNotFound "is an action not a filter"
