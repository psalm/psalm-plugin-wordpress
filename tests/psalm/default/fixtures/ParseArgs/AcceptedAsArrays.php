<?php // The result of wp_parse_args() is accepted where an array is expected

namespace ParseArgs\AcceptedAsArrays;

// non-empty args give a non-empty array
/** @return non-empty-array<string, int> */
function options(): array { return [ 'a' => 1 ]; }
/** @return array{foo?: int} */
function defaults(): array { return []; }
/** @param non-empty-array $value */
function takes_non_empty( array $value ): void {}

takes_non_empty( wp_parse_args( options(), defaults() ) );

/** @param array<array-key, mixed> $defaults */
function with_any_defaults( bool $by_id, array $defaults ): void {
	takes_non_empty( wp_parse_args( $by_id ? [ 'id' => 1 ] : [ 'slug' => 'a' ], $defaults ) );
}

// template args
/**
 * @template T of array<string, int>
 * @param T $args
 */
function parse( array $args ): void {
	takes_array( wp_parse_args( $args ) );
	takes_array( wp_parse_args( $args, [ 'foo' => 'default' ] ) );
}

function takes_array( array $value ): void {}
