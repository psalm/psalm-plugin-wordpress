<?php // wp_parse_args() keeps a default which no key of the args can overwrite

namespace ParseArgs\KeysThatCannotCollide;

function title( string $key ): string {
	$result = wp_parse_args( [ strtolower( $key ) => 'foo' ], [ 'ID' => 42 ] );

	return get_the_title( $result['ID'] );
}
