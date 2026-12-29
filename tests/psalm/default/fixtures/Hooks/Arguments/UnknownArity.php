<?php // Documented params say nothing about the number of unknown arguments (global: string callbacks)

/** @param int ...$ids The ids. */
do_action( 'unknown_arity_batch', 10, ...[ 20 ] );
add_action( 'unknown_arity_batch', function ( int $a, int $b ): void {}, 10, 2 );

/** @param array{int, WP_Post, WP_Post} $args */
function unknown_arity_replay( array $args ): void {
	do_action_ref_array( 'post_updated', $args );
}

// WordPress passes no more than accepted_args
add_action( 'post_updated', function ( ...$ids ): void {
	echo (string) $ids[0];
}, 10, 1 );

// only do_action() passes an empty string instead of no arguments
do_action_ref_array( 'unknown_arity_output', [] );
add_action( 'unknown_arity_output', 'flush' );

// a type Psalm cannot parse is mixed, and the hooks after it are found
add_action( 'unknown_arity_later', function (): void {} );
/**
 * @param int                  $id
 * @param class-string<object> $class
 */
do_action_ref_array( 'unknown_arity_before', [ 1, stdClass::class ] );
do_action( 'unknown_arity_later' );
