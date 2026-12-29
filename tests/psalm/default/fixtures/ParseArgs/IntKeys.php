<?php // wp_parse_args() with int keys keeps the named defaults and the kind of the keys

namespace ParseArgs\IntKeys;

// a positional value next to a named default
$result = wp_parse_args( [ 'featured' ], [ 'title' => 'News' ] );
echo esc_html( $result['title'] );

// int keys stay int keys
/**
 * @param array<int, string> $ids
 * @return array<int, string>
 */
function labels( array $ids ): array {
	return wp_parse_args( [], $ids );
}
