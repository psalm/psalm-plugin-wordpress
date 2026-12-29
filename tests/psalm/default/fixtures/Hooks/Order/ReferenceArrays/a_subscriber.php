<?php // The elements of the array are the arguments of the hook

namespace Hooks\Order\ReferenceArrays;

add_action( 'order_reference_two', function ( int $a, int $b ): void {}, 10, 2 );
add_action( 'order_reference_two', function ( int $a, int $b, int $c ): void {}, 10, 3 ); // error: InvalidArgument "Argument 2 of add_action expects", InvalidArgument "Argument 4 of add_action expects int<0, 2>"
add_action( 'order_reference_unknown', function ( int $a, int $b ): void {}, 10, 2 );
/** @psalm-suppress DeprecatedHook */
add_filter( 'order_reference_deprecated', function ( string $a, int $b, int $c ): string {
	return $a;
}, 10, 3 );
/** @psalm-suppress DeprecatedHook */
add_action( 'order_reference_deprecated_none', function (): void {}, 10, 1 ); // error: InvalidArgument "Argument 4 of add_action expects 0"
