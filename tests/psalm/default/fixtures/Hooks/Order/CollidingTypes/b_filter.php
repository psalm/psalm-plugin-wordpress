<?php // The other kinds of a_action.php

namespace Hooks\Order\CollidingTypes;

/** @param array<array-key, string> $rows */
$rows = apply_filters( 'colliding_action_first', [ 'a' ] ); // error: HookNameCollision "is also an action"
foreach ( $rows as $row ) {
	echo $row;
}

/** @param int $id */
do_action( 'colliding_filter_first', 1 ); // error: HookNameCollision "is also a filter"
add_action( 'colliding_filter_first', static function ( int $id ): void {} );
add_action( 'colliding_filter_first', static function ( array $rows ): void {} ); // error: InvalidArgument "Argument 2 of add_action expects"

function show_panels( string $section ): void {
	/** @param int $id */
	do_action( "colliding_panels_{$section}", 1 ); // error: HookNameCollision "is also a filter"
	/** @param array<array-key, string> $panels */
	apply_filters( "colliding_panels_{$section}", [ 'a' ] ); // error: HookNameCollision "is also an action"
}

// a callback can add keys
/** @param array<array-key, string> $labels */
$labels = apply_filters( 'colliding_filter_first', [ 'main' => 'Home' ] ); // error: HookNameCollision "is also an action"
if ( isset( $labels['extra'] ) ) {
	echo $labels['extra'];
}
