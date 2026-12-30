<?php // Functions accept what WordPress accepts

namespace Overrides\AcceptedArguments;

use function Psalm\Testing\assertType;

// 'yes' and 'no' are deprecated, but work
update_option( 'shop', 1, 'no' );
add_option( 'shop', 1, '', 'yes' );
add_option( 'shop', 1, null, 'no' );
update_option( 'shop', 1, 'never' ); // error: InvalidArgument "Argument 3 of update_option"
add_option( 'shop', 1, 'no' ); // error: InvalidArgument "Argument 3 of add_option"
add_option( 'shop', 1, '', 'never' ); // error: InvalidArgument "Argument 4 of add_option"

$response = rest_do_request( new \WP_REST_Request( 'GET', '/wp/v2/posts' ) );
assertType( '\WP_REST_Response', $response );
rest_do_request( $response ); // error: InvalidArgument "Argument 1 of rest_do_request"

$date = current_time( 'mysql', 1 );
$timestamp = current_time( 'timestamp', 1 );
assertType( 'string', $date );
assertType( 'int', $timestamp );
current_time( 'mysql', 'gmt' ); // error: InvalidArgument "Argument 2 of current_time"

request_filesystem_credentials( '', '', false, false, null );
request_filesystem_credentials( '', '', false, true ); // error: InvalidArgument "Argument 4 of request_filesystem_credentials"

function slugs( string $slug, string $namespace ): void {
	add_menu_page( 'Shop', 'Shop', 'manage_options', $slug );
	add_submenu_page( 'shop', 'Shop', 'Shop', 'manage_options', $slug );
	register_rest_route( $namespace, $slug );
	add_menu_page( 'Shop', 'Shop', 'manage_options', 1 ); // error: InvalidArgument "Argument 4 of add_menu_page"
	add_submenu_page( 'shop', 'Shop', 'Shop', 'manage_options', 1 ); // error: InvalidArgument "Argument 5 of add_submenu_page"
	register_rest_route( $namespace, 1 ); // error: InvalidArgument "Argument 2 of register_rest_route"
}
