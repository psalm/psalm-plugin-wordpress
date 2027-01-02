<?php // The other hooks with the names of a_first.php

namespace Hooks\Order\PatternsOfOneLength;

function last_save( string $field_id, bool $updated ): void {
	/** @param bool $updated */
	do_action( "one_length_filter_first_save_field_{$field_id}", $updated );
}

function last_attributes( string $element ): mixed {
	/** @param array $attributes */
	return apply_filters( "one_length_action_first_{$element}_attributes", [] );
}

function last_list( string $element ): mixed {
	/** @param array $list */
	return apply_filters( "one_length_two_filters_{$element}_attributes", [] );
}

function last_args( string $element ): void {
	/**
	 * @param int   $id
	 * @param array $attributes
	 */
	do_action( "one_length_two_actions_{$element}_attributes", 1, [] );
}

function last_label( string $element ): mixed {
	/** @param string $label */
	return apply_filters( "one_length_same_types_{$element}_attributes", 'Sale' );
}
