<?php // The other calls of the hooks of a_first.php

namespace Hooks\Order\DeprecatedTags;

do_action( 'order_tags_first' );
/** @deprecated 2.0 */
do_action( 'order_tags_last' );
/** @deprecated 2.0 */
do_action( 'order_tags_both' );

add_action( 'order_tags_first', function (): void {} );
add_action( 'order_tags_last', function (): void {} );
