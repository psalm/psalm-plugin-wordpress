<?php // accepted_args may be higher than the number of arguments, and a user function may declare fewer than it gets

namespace Hooks\Arguments\AcceptedArgs;

function needs_two( bool $show, int $id ): bool {
	return $show && $id > 0;
}

add_filter( 'show_admin_bar', '__return_false', 10, 2 );
add_filter( 'show_admin_bar', fn( bool $show ): bool => $show, 10, 4 );
add_filter( 'show_admin_bar', __NAMESPACE__ . '\needs_two', 10, 2 ); // error: InvalidArgument "Argument 2 of add_filter expects callable[impure](bool):bool, but callable[impure](bool, int):bool provided"

/** @param int $id The id. */
do_action( 'accepted_args_saved', 1 );

function saved(): void {}

add_action( 'accepted_args_saved', __NAMESPACE__ . '\saved', 10, 1 );
// a built-in function throws on the argument that it does not declare
add_action( 'accepted_args_saved', 'flush' ); // error: PossiblyInvalidArgument "Argument 2 of add_action expects callable[impure](int), but possibly different type callable[impure]():void provided"

add_action( 'accepted_args_saved', function ( int $id ): void {}, 10, 3 );
add_action( 'accepted_args_saved', function ( int $id, int $user ): void {}, 10, 3 ); // error: InvalidScalarArgument "Argument 2 of add_action expects callable[impure](int), but Closure[pure](int, int):void provided"

/**
 * @param int $id   The id.
 * @param int $user The user.
 */
do_action( 'accepted_args_purged', 1, 2 );

function purged_id( int $id ): void {}

function purged_label( string $label ): void {}

add_action( 'accepted_args_purged', __NAMESPACE__ . '\purged_id', 10, 2 );
add_action( 'accepted_args_purged', __NAMESPACE__ . '\purged_label', 10, 2 ); // error: InvalidScalarArgument "Argument 2 of add_action expects callable[impure](int), but callable[impure](string):void provided"

/**
 * @param bool $visible Whether it is shown.
 * @param int  $id      The id.
 */
$visible = apply_filters( 'accepted_args_visible', true, 1 );

add_filter( 'accepted_args_visible', '__return_true', 10, 2 );

// a method that declares fewer params than the hook has gets what it declares
final class Purger {
	public static function hooks(): void {
		add_action( 'accepted_args_purged', [ __CLASS__, 'purge' ], 10, 4 );
		add_action( 'accepted_args_purged', [ __CLASS__, 'purge_label' ], 10, 4 ); // error: InvalidScalarArgument "Argument 2 of add_action expects callable[impure](int), but callable[impure](string):void provided"
	}

	public static function purge( int $id ): void {}

	public static function purge_label( string $label ): void {}
}

// in a trait, "self" is the class that uses it, which can override the method
trait Purges {
	public static function hooks(): void {
		add_action( 'accepted_args_purged', [ self::class, 'purge' ], 10, 2 );
		add_action( 'accepted_args_purged', self::class . '::purge', 10, 2 );
	}

	public static function purge( int $id ): void {}
}

final class Overrides {
	use Purges;

	public static function purge( int $id, int $user ): void {}
}

/** @param string $label The label. */
$label = apply_filters( 'accepted_args_label', 'a' );

// a filter needs its value
add_filter( 'accepted_args_label', fn( string $label ): string => $label, 10, 0 ); // error: InvalidArgument "Argument 2 of add_filter expects callable[impure]():string, but Closure[pure](string):string provided", InvalidArgument "Argument 4 of add_filter expects int<1, max>, but 0 provided"

// a filter of "bool|string[]" can replace the value without reading it
add_filter( 'allowed_block_types_all', '__return_true', 10, 0 );
