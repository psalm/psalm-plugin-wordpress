<?php // The subscribers between the hooks of a_first.php and c_last.php

namespace Hooks\Order\PatternsOfOneLength;

use function Psalm\Testing\assertType;

// the field "product_attributes" is saved, or the element "save_field_product" has attributes
add_filter( 'one_length_action_first_save_field_product_attributes', static function ( bool $updated ): void {} );
add_filter( 'one_length_filter_first_save_field_product_attributes', static function ( bool $updated ): void {} );
add_action( 'one_length_action_first_save_field_product_attributes', static fn( array $attributes ): array => $attributes );
add_action( 'one_length_filter_first_save_field_product_attributes', static fn( array $attributes ): array => $attributes );

add_filter( 'one_length_two_filters_save_field_product_attributes', static fn( string $price ): string => $price );
add_filter( 'one_length_two_filters_save_field_product_attributes', static fn( array $list ): array => $list );

add_action( 'one_length_unknown_args_save_field_product_attributes', static function ( $value ): void {
	assertType( 'mixed', $value ); // one of them can pass anything
} );

// both pass a string
add_filter( 'one_length_same_types_save_field_product_attributes', static fn( array $label ): array => $label ); // error: InvalidArgument "expects callable[impure](string):string"

// the core has the filters pre_option_{$option} and pre_{$taxonomy}_{$field}, which has more variables
add_filter( 'pre_option_one_length', static fn( mixed $value, array $option ): mixed => $value, 10, 2 ); // error: InvalidArgument "expects callable[impure](mixed, string)"

// only one of them fits
add_action( 'one_length_action_first_save_field_price', static function ( array $updated ): void {} ); // error: InvalidArgument "expects callable[impure](bool)"
add_action( 'one_length_filter_first_save_field_price', static function ( array $updated ): void {} ); // error: InvalidArgument "expects callable[impure](bool)"
add_filter( 'one_length_action_first_input_attributes', static fn( bool $attributes ): bool => $attributes ); // error: InvalidArgument "expects callable[impure](array<array-key, mixed>):array<array-key, mixed>"
add_filter( 'one_length_filter_first_input_attributes', static fn( bool $attributes ): bool => $attributes ); // error: InvalidArgument "expects callable[impure](array<array-key, mixed>):array<array-key, mixed>"
