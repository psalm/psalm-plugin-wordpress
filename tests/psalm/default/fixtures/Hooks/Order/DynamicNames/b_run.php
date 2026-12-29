<?php // The publisher with a fully dynamic name

namespace Hooks\Order\DynamicNames;

/** @param non-empty-string $hook */
function run( string $hook ): void {
	do_action( $hook );
}
