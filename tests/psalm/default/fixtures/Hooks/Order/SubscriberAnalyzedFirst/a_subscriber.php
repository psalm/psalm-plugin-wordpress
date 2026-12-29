<?php // A hook declared by a file analyzed later is known

// subscription in a file analyzed without the declaring one
add_action( 'order_plain', function (): void {}, 10, 0 );
