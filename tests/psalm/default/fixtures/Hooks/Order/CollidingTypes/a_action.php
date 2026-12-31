<?php // An action and a filter of the same name don't mix their types, in any order of the files

namespace Hooks\Order\CollidingTypes;

/** @param int $id */
do_action( 'colliding_action_first', 1 ); // error: HookNameCollision "is also a filter"
/** @param array<array-key, string> $rows */
$rows = apply_filters( 'colliding_filter_first', [ 'a' ] ); // error: HookNameCollision "is also an action"
foreach ( $rows as $row ) {
	echo $row;
}

add_filter( 'colliding_panels_shop', static fn( array $panels ): array => [ 'cart' ] );
add_action( 'colliding_panels_shop', static function ( int $id ): void {} );
