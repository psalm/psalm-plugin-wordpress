<?php // Two dynamic names of the same length can fit a name: the one that is read first says nothing about the other

namespace Hooks\Order\PatternsOfOneLength;

function first_save( string $field_id, bool $updated ): void {
	/** @param bool $updated */
	do_action( "one_length_action_first_save_field_{$field_id}", $updated );
}

function first_attributes( string $element ): mixed {
	/** @param array $attributes */
	return apply_filters( "one_length_filter_first_{$element}_attributes", [] );
}

function first_price( string $field_id ): mixed {
	/** @param string $price */
	return apply_filters( "one_length_two_filters_save_field_{$field_id}", '12' );
}

function first_known( string $field_id ): void {
	/** @param int $id */
	do_action( "one_length_unknown_args_save_field_{$field_id}", 1 );
}

function first_label( string $field_id ): mixed {
	/** @param string $label */
	return apply_filters( "one_length_same_types_save_field_{$field_id}", 'Sale' );
}
