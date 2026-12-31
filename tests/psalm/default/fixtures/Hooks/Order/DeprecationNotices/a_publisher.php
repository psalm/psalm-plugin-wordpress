<?php // The notice for a deprecated hook can be in another file than its invocation

namespace Hooks\Order\DeprecationNotices;

/** @deprecated 2.0 */
do_action( 'order_notices_saved', 1 );
/** @deprecated 2.0 */
do_action( 'order_notices_tagged', 1 ); // error: DeprecatedHook "Hook "order_notices_tagged" is deprecated"

_deprecated_hook( 'order_notices_closed', '2.0' );

function change( string $status ): void {
	/** @deprecated 2.0 */
	do_action( "order_notices_change_{$status}", 1 );
}
