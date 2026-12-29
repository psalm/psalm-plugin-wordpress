<?php // A name with only a separator does not set the types of the hooks it matches

namespace Hooks\Order\SeparatorOnlyTypes;

$hook = 'order_types/payment';
do_action( $hook, 42 );
add_action( 'order_types/payment', function ( int $id ): void {}, 10, 1 );
