<?php // An imported constant is not the global one of the same name

namespace {
	const ORDER_CONSTANT_EVENT = 'order_constant_heading';
	/** @psalm-suppress MixedAssignment */
	$result = apply_filters( ORDER_CONSTANT_EVENT, 'Hello' );
	add_action( 'order_constant_saved', function ( int $id ): void {} );
}

namespace Hooks\Order\ConstantNames\Lib {
	const ORDER_CONSTANT_EVENT = 'order_constant_saved';
}

namespace Hooks\Order\ConstantNames\App {
	use const Hooks\Order\ConstantNames\Lib\ORDER_CONSTANT_EVENT;

	do_action( ORDER_CONSTANT_EVENT, 42 );
}
