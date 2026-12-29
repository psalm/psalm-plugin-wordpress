<?php // A hook name that cannot be resolved is not checked and does not stop the checks of the next ones

namespace Hooks\Names\Unresolvable;

// hook names that cannot be resolved
function f( bool $flag, string $name, array $hooks, object $o ): void {
	do_action( match ( $flag ) { true => 'a', false => 'b' } );
	do_action( $flag ? 'a' : 'b' );
	do_action( 'prefix_' . ( $flag ? 'a' : 'b' ) );
	do_action( $$name ); // error: MixedArgument "Argument 1 of do_action"
	do_action( "prefix_{$$name}" );
	do_action( $hooks[ $flag ? 0 : 1 ] ); // error: MixedArgument "Argument 1 of do_action"
	do_action( $hooks[''] ); // error: MixedArgument "Argument 1 of do_action"
	do_action( ( clone $o )->name ); // error: MixedArgument "Argument 1 of do_action"
	apply_filters( $flag ? 'a' : 'b', 1 );
}

// hook name appending to an array
function append( array $hooks ): void {
	do_action( $hooks[] ); // error: MixedArgument "Argument 1 of do_action"
}

// unknown hook after a name that cannot be resolved
function unknown( bool $flag ): void {
	do_action( $flag ? 'a' : 'b' );
}

do_action( 'unresolvable_known_action' );

add_action( 'unresolvable_known_acton', function () {} ); // error: HookNotFound "unresolvable_known_acton"

// documented hook after a name that cannot be resolved
function filtered( bool $flag ): void {
	apply_filters( $flag ? 'a' : 'b', 1 );
}

/**
 * @param int $count The count.
 */
$result = apply_filters( 'unresolvable_documented', 1 );

add_filter( 'unresolvable_documented', function ( int $count ) {
	return $count;
} );
