<?php // The types of the callback parameters, the return type and an explicit accepted_args are checked

// wrong type of an optional param
/** @param string $content The content. */
do_action( 'np_invalid_optional', 'a' );

function np_invalid_optional( int $a = 0 ): void {}

add_action( 'np_invalid_optional', 'np_invalid_optional' ); // error: InvalidScalarArgument "callable[impure](int=):void provided"

// wrong filter return type without params
/** @param string $content The content. */
$result = apply_filters( 'np_invalid_return', 'a' );

function np_invalid_return(): int {
	return 1;
}

add_filter( 'np_invalid_return', 'np_invalid_return' ); // error: InvalidScalarArgument "callable[impure]():int provided"

// explicit accepted_args on a hook with a param
/** @param string $content The content. */
do_action( 'np_invalid_explicit', 'a' );

function np_invalid_explicit(): void {}

add_action( 'np_invalid_explicit', 'np_invalid_explicit', 10, 1 ); // error: PossiblyInvalidArgument "possibly different type callable[impure]():void"

// accepted_args from a variable with a known value
/** @param string $content The content. */
do_action( 'np_invalid_variable', 'a' );

function np_invalid_variable(): void {}

$n = 1;
add_action( 'np_invalid_variable', 'np_invalid_variable', 10, $n ); // error: PossiblyInvalidArgument "possibly different type callable[impure]():void"
