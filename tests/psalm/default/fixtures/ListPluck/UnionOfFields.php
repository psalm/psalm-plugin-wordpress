<?php // wp_list_pluck() reads each field of a union of names

namespace ListPluck\UnionOfFields;

function label( bool $long ): string {
	$rows = [ [ 'short' => 'A', 'long' => 'B' ] ];

	return wp_list_pluck( $rows, $long ? 'long' : 'short' )[0];
}

// the keys stay without an index key
/** @return array<int, int> */
function ids( bool $by_parent ): array {
	$rows = [ [ 'ID' => 5, 'parent' => 2 ] ];

	return wp_list_pluck( $rows, 'ID', $by_parent ? 'parent' : null );
}
