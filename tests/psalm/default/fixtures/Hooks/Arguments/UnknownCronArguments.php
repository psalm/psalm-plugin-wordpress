<?php // The arguments of a cron event are only known from a literal array or a docblock

namespace Hooks\Arguments\UnknownCronArguments;

/** @param list<int> $ids */
function schedule( array $ids ): void {
	wp_schedule_single_event( 1, 'unknown_cron_variable', $ids );
	wp_schedule_single_event( 1, 'unknown_cron_call', array_reverse( $ids ) );
	/** @param int $id The id. */
	wp_schedule_single_event( 1, 'unknown_cron_documented', $ids );
	wp_schedule_single_event( 1, 'unknown_cron_literal', [ 1 ] );
	wp_schedule_single_event( 1, 'unknown_cron_none' );
}

add_action( 'unknown_cron_variable', function ( int $a, int $b ): void {}, 10, 2 );
add_action( 'unknown_cron_call', function ( int $a, int $b ): void {}, 10, 2 );
add_action( 'unknown_cron_documented', function ( int $a ): void {}, 10, 2 ); // error: InvalidArgument "Argument 4 of add_action expects int<0, 1>"
add_action( 'unknown_cron_literal', function ( int $a ): void {}, 10, 2 ); // error: InvalidArgument "Argument 4 of add_action expects int<0, 1>"
add_action( 'unknown_cron_none', function (): void {}, 10, 1 ); // error: InvalidArgument "Argument 4 of add_action expects 0"
