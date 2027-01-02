<?php // The calls of a hook with and without a tag can be in any files, and its subscribers too

namespace Hooks\Order\DeprecatedTags;

add_action( 'order_tags_first', function (): void {} );
add_action( 'order_tags_last', function (): void {} );

/** @deprecated 2.0 */
do_action( 'order_tags_first' );
do_action( 'order_tags_last' );
/** @deprecated 2.0 */
do_action( 'order_tags_both' );
