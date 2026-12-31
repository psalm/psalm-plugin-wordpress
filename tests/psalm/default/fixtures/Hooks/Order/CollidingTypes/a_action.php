<?php // An action and a filter of the same name don't mix their types, in any order of the files

namespace Hooks\Order\CollidingTypes;

/** @param int $id */
do_action( 'colliding_action_first', 1 ); // error: HookNameCollision "is also a filter"
$rows = apply_filters( 'colliding_filter_first', [ 'a' ] ); // error: HookNameCollision "is also an action"
foreach ( $rows as $row ) {
	echo $row;
}
