<?php // An action without arguments passes an empty string, whose type is not checked. A cron event leaves them unknown

namespace Hooks\CallbacksWithoutParameters\EmptyString;

do_action( 'empty_string_ping' );

function takes_string( string $hook ): void {}

function takes_int( int $hook ): void {}

add_action( 'empty_string_ping', __NAMESPACE__ . '\takes_string' );
add_action( 'empty_string_ping', __NAMESPACE__ . '\takes_int' );
add_action( 'empty_string_ping', function ( array $hook ): void {} );
add_action( 'empty_string_ping', 'strlen' );
add_action( 'empty_string_ping', 'flush', 10, 0 );
// the type is unknown for a closure too: its checks of the value are not reported
add_action( 'empty_string_ping', function ( $force = false ): void {
	if ( $force === true ) {
		echo 'forced';
	}
} );
add_action( 'empty_string_ping', function ( string $hook, string $other ): void {} ); // error: InvalidArgument "Argument 2 of add_action expects callable[impure](mixed), but Closure[pure](string, string):void provided"
add_action( 'empty_string_ping', __NAMESPACE__ . '\takes_string', 10, 0 ); // error: InvalidArgument "Argument 2 of add_action expects callable[impure](), but callable[impure](string):void provided"
add_action( 'empty_string_ping', 'flush', 10, 1 ); // error: HookInvalidArgs "Hook "empty_string_ping" does not accept any args, but WordPress passes an empty string to the callback and the built-in function "flush" throws on it. Please pass 0 as 4th argument"

wp_schedule_single_event( 1, 'empty_string_cron' );
// WP-Cron passes nothing, so the arguments stay unknown although do_action() passes an empty string
do_action( 'empty_string_cron' );

add_action( 'empty_string_cron', __NAMESPACE__ . '\takes_string' );
add_action( 'empty_string_cron', 'flush' );
