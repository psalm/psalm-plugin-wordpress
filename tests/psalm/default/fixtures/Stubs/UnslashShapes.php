<?php // wp_unslash() keeps the shape of an array

namespace Stubs\UnslashShapes;

/** @param array{name: string, id: int} $input */
function show_name( array $input ): string {
	$data = wp_unslash( $input );
	return $data['name'];
}

/** @param list<string> $input @return list<string> */
function names( array $input ): array {
	return wp_unslash( $input );
}
