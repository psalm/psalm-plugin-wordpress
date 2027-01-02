<?php // A callback that needs more than the hook passes, or cannot be called, is reported

// requires two params on a hook without args
do_action( 'np_invalid_one' );

function np_invalid_one( int $a, int $b ): void {}

add_action( 'np_invalid_one', 'np_invalid_one' ); // error: InvalidArgument "Argument 2 of add_action expects callable[impure](mixed), but callable[impure](int, int):void provided"

// requires more params than it gets
/** @param string $content The content. */
do_action( 'np_invalid_two', 'a' );

final class NpInvalidTwo {
	public function two( $a, $b ): void {} // error: MissingParamType "$a", MissingParamType "$b"

	public function hooks(): void {
		add_action( 'np_invalid_two', [ $this, 'two' ] ); // error: InvalidArgument "callable[impure](mixed, mixed):void provided"
	}
}

// private method
do_action( 'np_invalid_private' );

final class NpInvalidPrivate {
	private static function init(): void {}
}

add_action( 'np_invalid_private', [ NpInvalidPrivate::class, 'init' ] ); // error: InvalidArgument "non-public callable"

// built-in function on a hook without args
do_action( 'np_invalid_builtin' );

add_action( 'np_invalid_builtin', 'flush' ); // error: HookInvalidArgs "throws on it"

// no argument at all with accepted_args 0
do_action( 'np_invalid_explicit_none' );

function np_invalid_explicit_none( string $a ): void {}

add_action( 'np_invalid_explicit_none', 'np_invalid_explicit_none', 10, 0 ); // error: InvalidArgument "Argument 2 of add_action expects callable[impure](), but callable[impure](string):void provided"
