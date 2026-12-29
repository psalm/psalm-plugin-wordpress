<?php // With an unknown accepted_args any number of parameters is accepted, the return type still counts

// unknown accepted_args (global: string callbacks)
/**
 * @param string $content The content.
 * @param int    $id      The id.
 */
$result = apply_filters( 'np_valid_count', 'a', 1 );
do_action( 'np_valid_count_none' );

function np_valid_count_zero(): string {
	return 'b';
}

function np_valid_count_two( string $content, int $id ): string {
	return $content . $id;
}

function np_valid_count_init(): void {}

function np_valid_count_register( int $n ): void {
	add_filter( 'np_valid_count', 'np_valid_count_zero', 10, $n );
	add_filter( 'np_valid_count', 'np_valid_count_two', 10, $n );
	add_filter( 'np_valid_count', 'np_valid_count_zero', accepted_args: $n );
	add_filter( 'np_valid_count', 'np_valid_count_two', accepted_args: $n );
	add_action( 'np_valid_count_none', 'np_valid_count_init', 10, $n );
}

// a variable is not a known count, even if Psalm knows its value
$n = 2;
add_filter( 'np_valid_count', 'np_valid_count_zero', 10, $n );

// closures take the types of their parameters from the hook
function np_valid_count_closure( bool $use_id ): void {
	add_filter( 'np_valid_count', fn( $content ) => trim( $content ), 10, $use_id ? 2 : 1 );
	add_filter( 'np_valid_count', fn( $content, $id ) => trim( $content ) . $id, 10, $use_id ? 2 : 1 );
	add_filter( 'np_valid_count', fn( $content ) => strlen( $content ), 10, $use_id ? 2 : 1 ); // error: InvalidScalarArgument "Closure[pure](string):int<0, max> provided"
}

// wrong filter return type with an unknown accepted_args
/** @param string $content The content. */
$result = apply_filters( 'np_invalid_count_return', 'a' );

function np_invalid_count_return(): int {
	return 1;
}

function np_invalid_count_register( int $n ): void {
	add_filter( 'np_invalid_count_return', 'np_invalid_count_return', accepted_args: $n ); // error: InvalidScalarArgument "callable[impure]():int provided"
}
