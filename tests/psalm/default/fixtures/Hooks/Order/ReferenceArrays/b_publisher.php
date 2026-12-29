<?php // The publisher of the hooks of a_subscriber.php

namespace Hooks\Order\ReferenceArrays;

do_action_ref_array( 'order_reference_two', [ 1, 2 ] );
do_action( 'order_reference_unknown', 1 );
/** @psalm-suppress MixedAssignment */
$result = apply_filters_deprecated( 'order_reference_deprecated', [ 'a', 1, 2 ], '1.0' );
do_action_deprecated( 'order_reference_deprecated_none', [], '1.0', 'order_reference_two', 'Gone.' );

/** @param list<int> $args */
function publish( array $args ): void {
	do_action_ref_array( 'order_reference_unknown', $args );
}
