<?php // Some filters of WordPress may return false although they document another type

namespace Hooks\FalseReturnFilters;

add_filter( 'admin_email_check_interval', '__return_false' );
add_filter( 'big_image_size_threshold', '__return_false' );
add_filter( 'block_core_navigation_render_fallback', '__return_false' );
add_filter( 'old_slug_redirect_url', '__return_false' );
add_filter( 'redirect_canonical', '__return_false' );
add_filter( 'script_loader_src', '__return_false' );
add_filter( 'style_loader_src', '__return_false' );
add_filter( 'widget_display_callback', '__return_false' );
add_filter( 'widget_form_callback', '__return_false' );
add_filter( 'widget_update_callback', '__return_false' );
add_filter( 'wp_redirect', '__return_false' );
add_filter( 'wpmu_welcome_user_notification', '__return_false' );
add_filter( 'wp_sitemaps_stylesheet_index_url', '__return_false' );
add_filter( 'wp_sitemaps_stylesheet_url', '__return_false' );
// the previous value does not matter
add_filter( 'wp_redirect', '__return_false', 10, 0 );
// only the return type is wider: the callback still gets a string
add_filter( 'script_loader_src', static fn( string $url ): string|false => str_contains( $url, 'emoji' ) ? false : $url );
add_filter( 'style_loader_src', static fn( string $url ): string => $url );

add_filter( 'redirect_canonical', static fn( string $url ): array => [ $url ] ); // error: InvalidArgument "Argument 2 of add_filter expects callable[impure](string):(false|string)"
// another filter of the same type
add_filter( 'the_title', '__return_false' ); // error: InvalidScalarArgument "Argument 2 of add_filter expects callable[impure]():string"
