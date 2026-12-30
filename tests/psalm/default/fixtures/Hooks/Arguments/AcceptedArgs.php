<?php // WordPress passes what exists if accepted_args is higher than the number of arguments

namespace Hooks\Arguments\AcceptedArgs;

function needs_two( bool $show, int $id ): bool {
	return $show && $id > 0;
}

add_filter( 'show_admin_bar', '__return_false', 10, 2 );
add_filter( 'show_admin_bar', fn( bool $show ): bool => $show, 10, 4 );
add_filter( 'show_admin_bar', __NAMESPACE__ . '\needs_two', 10, 2 ); // error: InvalidArgument "Argument 2 of add_filter expects callable[impure](bool):bool, but callable[impure](bool, int):bool provided"

/** @param int $id The id. */
do_action( 'accepted_args_saved', 1 );

add_action( 'accepted_args_saved', function ( int $id ): void {}, 10, 3 );
add_action( 'accepted_args_saved', function ( int $id, int $user ): void {}, 10, 3 ); // error: InvalidScalarArgument "Argument 2 of add_action expects callable[impure](int), but Closure[pure](int, int):void provided"

/** @param string $label The label. */
$label = apply_filters( 'accepted_args_label', 'a' );

// a filter needs its value
add_filter( 'accepted_args_label', fn( string $label ): string => $label, 10, 0 ); // error: InvalidArgument "Argument 2 of add_filter expects callable[impure]():string, but Closure[pure](string):string provided", InvalidArgument "Argument 4 of add_filter expects int<1, max>, but 0 provided"
