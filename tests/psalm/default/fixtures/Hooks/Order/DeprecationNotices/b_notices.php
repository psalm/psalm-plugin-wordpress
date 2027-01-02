<?php // The notices for the hooks of a_publisher.php, and the invocation of another one

namespace Hooks\Order\DeprecationNotices;

do_action_deprecated( 'order_notices_saved', [ 1 ], '2.0' );

// the name of the variable does not matter
function tell( string $event ): void {
	do_action_deprecated( "order_notices_change_{$event}", [ 1 ], '2.0' );
}

/** @deprecated 2.0 */
do_action( 'order_notices_closed', 1 );
do_action( 'order_notices_tagged', 2 ); // error: DeprecatedHook "Hook "order_notices_tagged" is deprecated"
add_action( 'order_notices_closed', function ( int $id ): void {} ); // error: DeprecatedHook "Hook "order_notices_closed" is deprecated"
