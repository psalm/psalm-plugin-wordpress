<?php // A published name with only a separator matches subscriptions

// name with only a separator matches subscriptions
add_action( 'order_group/saved', function (): void {}, 10, 0 );
