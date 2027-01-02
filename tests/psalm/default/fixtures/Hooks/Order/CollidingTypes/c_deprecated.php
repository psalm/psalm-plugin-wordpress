<?php // The notice between the two declarations is for both

namespace Hooks\Order\CollidingTypes;

did_action( 'colliding_closed' ); // error: DeprecatedHook "Hook "colliding_closed" is deprecated"
did_filter( 'colliding_closed' ); // error: DeprecatedHook "Hook "colliding_closed" is deprecated"

/** @psalm-suppress HookNameCollision, MixedAssignment */
function close(): void {
	$value = apply_filters( 'colliding_closed', 1 );
	_deprecated_hook( 'colliding_closed', '2.0' );
	do_action( 'colliding_closed', $value );
}
