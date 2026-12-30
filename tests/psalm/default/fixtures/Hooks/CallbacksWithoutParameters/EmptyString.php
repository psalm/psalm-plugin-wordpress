<?php // An action without arguments passes an empty string, but WP-Cron passes nothing

namespace Hooks\CallbacksWithoutParameters\EmptyString;

do_action( 'empty_string_ping' );

function takes_string( string $hook ): void {}

function takes_int( int $hook ): void {}

add_action( 'empty_string_ping', __NAMESPACE__ . '\takes_string' );
add_action( 'empty_string_ping', __NAMESPACE__ . '\takes_string', 10, 1 );
add_action( 'empty_string_ping', function ( $hook ): void {} );
add_action( 'empty_string_ping', fn( string $hook ) => null );
add_action( 'empty_string_ping', 'strlen' );
add_action( 'empty_string_ping', 'flush', 10, 0 );
add_action( 'empty_string_ping', __NAMESPACE__ . '\takes_int' ); // error: InvalidScalarArgument "Argument 2 of add_action expects callable[impure](string), but callable[impure](int):void provided"
// no "string" for a param with a default: its own checks of the value stay unreported
add_action( 'empty_string_ping', function ( $force = false ): void { // error: MissingClosureParamType "$force"
	if ( $force === true ) {
		echo 'forced';
	}
} );
add_action( 'empty_string_ping', function ( array $hook ): void {} ); // error: InvalidArgument "Argument 2 of add_action expects callable[impure]()|callable[impure](string), but Closure[pure](array<array-key, mixed>):void provided"
add_action( 'empty_string_ping', function ( string $hook, string $other ): void {} ); // error: InvalidScalarArgument "Argument 2 of add_action expects callable[impure]()|callable[impure](string), but Closure[pure](string, string):void provided"
add_action( 'empty_string_ping', __NAMESPACE__ . '\takes_string', 10, 0 ); // error: InvalidArgument "Argument 2 of add_action expects callable[impure](), but callable[impure](string):void provided"
add_action( 'empty_string_ping', 'flush', 10, 1 ); // error: HookInvalidArgs "Hook "empty_string_ping" does not accept any args, but WordPress passes an empty string to the callback and the built-in function "flush" throws on it. Please pass 0 as 4th argument"
// a call of a built-in function loads its signature, which must not change the report
\decbin( 1 );
add_action( 'empty_string_ping', 'decbin' ); // error: InvalidScalarArgument "Argument 2 of add_action expects callable[impure]()|callable[impure](string), but callable[pure](int):non-empty-string provided"

wp_schedule_single_event( 1, 'empty_string_cron' );
// the hook also runs without arguments from do_action()
do_action( 'empty_string_cron' );

add_action( 'empty_string_cron', function (): void {} );
add_action( 'empty_string_cron', 'flush' );
add_action( 'empty_string_cron', __NAMESPACE__ . '\takes_string' ); // error: InvalidArgument "Argument 2 of add_action expects callable[impure](), but callable[impure](string):void provided"
