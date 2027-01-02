<?php // With accepted_args 0 a filter calls the callback without arguments

namespace Hooks\CallbacksWithoutParameters\FilterWithAcceptedArgsZero;

add_filter( 'http_api_transports', static fn(): array => [ 'curl' ], 10, 0 );

/** @param string $label The label. */
$label = apply_filters( 'filter_zero_label', 'a' );

function zero_label(): string {
	return 'b';
}

function needs_label( string $label ): string {
	return $label;
}

final class Labels {
	public static function zero(): string {
		return 'b';
	}

	public static function needs( string $label ): string {
		return $label;
	}
}

// nothing is required of the callback
add_filter( 'filter_zero_label', static fn(): string => 'b', 10, 0 );
add_filter( 'filter_zero_label', __NAMESPACE__ . '\zero_label', 10, 0 );
add_filter( 'filter_zero_label', [ Labels::class, 'zero' ], 10, 0 );
add_filter( 'filter_zero_label', zero_label( ... ), 10, 0 );
add_filter( 'filter_zero_label', static fn( string $label = 'b' ): string => $label, 10, 0 );
add_filter( 'filter_zero_label', 'php_sapi_name', 10, 0 );

function unresolved( object $labels, string $method ): void {
	add_filter( 'filter_zero_label', [ $labels, $method ], 10, 0 );
}

// a required parameter gets no argument
add_filter( 'filter_zero_label', static fn( string $label ): string => $label, 10, 0 ); // error: InvalidArgument "Argument 2 of add_filter expects callable[impure]():string, but "
add_filter( 'filter_zero_label', __NAMESPACE__ . '\needs_label', 10, 0 ); // error: InvalidArgument "Argument 2 of add_filter expects callable[impure]():string, but "
add_filter( 'filter_zero_label', [ Labels::class, 'needs' ], 10, 0 ); // error: InvalidArgument "Argument 2 of add_filter expects callable[impure]():string, but "
add_filter( 'filter_zero_label', needs_label( ... ), 10, 0 ); // error: InvalidArgument "Argument 2 of add_filter expects callable[impure]():string, but "
add_filter( 'filter_zero_label', 'trim', 10, 0 ); // error: InvalidArgument "Argument 2 of add_filter expects callable[impure]():string, but "
