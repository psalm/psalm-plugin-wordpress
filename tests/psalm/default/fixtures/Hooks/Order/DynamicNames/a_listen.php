<?php // A fully dynamic name is not checked against the hooks of other files

namespace Hooks\Order\DynamicNames;

// fully dynamic name says nothing about other files
function listen( string $hook ): void {
	add_action( $hook, function ( string $value ): void {}, 10, 1 );
}
