<?php // The other kinds of a_action.php

namespace Hooks\Order\CollidingTypes;

$rows = apply_filters( 'colliding_action_first', [ 'a' ] ); // error: HookNameCollision "is also an action"
foreach ( $rows as $row ) {
	echo $row;
}

/** @param int $id */
do_action( 'colliding_filter_first', 1 ); // error: HookNameCollision "is also a filter"
add_action( 'colliding_filter_first', static function ( int $id ): void {} );
