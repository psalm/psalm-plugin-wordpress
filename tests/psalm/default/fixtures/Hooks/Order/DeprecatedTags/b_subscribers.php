<?php // The subscribers between the calls of a_first.php and c_last.php

namespace Hooks\Order\DeprecatedTags;

add_action( 'order_tags_first', function (): void {} );
add_action( 'order_tags_last', function (): void {} );
add_action( 'order_tags_both', function (): void {} ); // error: DeprecatedHook "Hook "order_tags_both" is deprecated"
