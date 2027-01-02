<?php // A tag on one of several calls of a hook deprecates that place, not the hook

namespace Hooks\DeprecatedTags\OneOfSeveralCalls;

// the tag on the second call
/** Fires when an order is paid. */
do_action( 'one_of_several_paid' );
/** @deprecated 7.6.0 Use "one_of_several_order_paid" */
do_action( 'one_of_several_paid' );
add_action( 'one_of_several_paid', function (): void {} );

// on the first call
/** @deprecated 7.6.0 Use "one_of_several_order_sent" */
do_action( 'one_of_several_sent' );
/** Fires when an order is sent. */
do_action( 'one_of_several_sent' );
add_action( 'one_of_several_sent', function (): void {} );

// a call without a docblock
/** @deprecated 7.6.0 */
do_action( 'one_of_several_closed' );
do_action( 'one_of_several_closed' );
add_action( 'one_of_several_closed', function (): void {} );

// a docblock that only refers to another one
/** @deprecated 7.6.0 */
apply_filters( 'one_of_several_total', 1 );
/** This filter is documented in includes/a.php */
apply_filters( 'one_of_several_total', 2 );
add_filter( 'one_of_several_total', '__return_zero' );

// every call has the tag
/** @deprecated 7.6.0 */
do_action( 'one_of_several_old' );
/** @deprecated 7.6.0 */
do_action( 'one_of_several_old' );
/** @deprecated 7.6.0 */
apply_filters( 'one_of_several_old_price', 1 );
/** @deprecated 7.6.0 */
apply_filters( 'one_of_several_old_price', 2 );
add_action( 'one_of_several_old', function (): void {} ); // error: DeprecatedHook "Hook "one_of_several_old" is deprecated"
add_filter( 'one_of_several_old_price', '__return_zero' ); // error: DeprecatedHook "Hook "one_of_several_old_price" is deprecated"

// the only call has the tag
/** @deprecated 7.6.0 */
do_action( 'one_of_several_once' );
add_action( 'one_of_several_once', function (): void {} ); // error: DeprecatedHook "Hook "one_of_several_once" is deprecated"
