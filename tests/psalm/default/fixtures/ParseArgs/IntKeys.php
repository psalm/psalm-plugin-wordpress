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

// possibly empty defaults keep the types too
/** @param array<int, string> $args */
function print_title( array $args, bool $has_title ): void {
	$result = wp_parse_args( $args, $has_title ? [ 'title' => 'News' ] : [] );
	echo esc_html( $result['title'] ?? '' );
}

/**
 * @param array<array-key, string> $args
 * @param array<array-key, string> $defaults
 * @return array<array-key, string>
 */
function options( array $args, array $defaults ): array {
	return wp_parse_args( $args, $defaults );
}

// clauses under int keys do not change a named default
/** @param array<int, array> $clauses */
function relation( array $clauses, bool $any ): string {
	$query = wp_parse_args( $clauses, $any ? [ 'relation' => 'OR' ] : [] );

	return (string) ( $query['relation'] ?? null );
}
