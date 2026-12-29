<?php // Unpacked arguments may be any number of arguments

namespace Hooks\Arguments\UnpackedArguments;

do_action( 'unpacked_invocation', ...[ 1, 2 ] );

/** @param list<int> $ids */
function publish( array $ids ): void {
	do_action( 'unpacked_declaration', ...$ids );
	/**
	 * @param int $id   The id.
	 * @param int $time The time.
	 */
	do_action( 'unpacked_documented', ...$ids );
}

add_action( 'unpacked_declaration', function ( int $a, int $b ): void {}, 10, 2 );
add_action( 'unpacked_documented', function ( int $id, int $time ): void {}, 10, 2 );
add_action( 'unpacked_documented', function ( array $id ): void {} ); // error: InvalidArgument "expects callable[impure](int):void"

do_action( 'unpacked_registration', 1, 2 );
$args = [ function ( int $a, int $b ): void {}, 10, 2 ];
add_action( 'unpacked_registration', ...$args );
