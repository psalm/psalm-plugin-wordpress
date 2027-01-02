<?php // The hook of c_publisher.php is known after it too

namespace Hooks\Order\UnreadNames;

did_action( 'unread_names_order_formatted' );
add_action( 'unread_names_order_formatted', function ( int $id ): void {} );
add_action( 'unread_names_order_fromatted', function ( int $id ): void {} ); // error: HookNotFound "Hook "unread_names_order_fromatted" not found"
