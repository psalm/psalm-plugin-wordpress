<?php // Several hooks can have the same dynamic name: the one that is read first says nothing about the others

namespace Hooks\Order\DifferentSpellings;

function first_label( string $field ): string {
	/**
	 * @param string $label
	 * @param int    $id
	 */
	return apply_filters( "spellings_label_first_{$field}", 'Sale', 1 );
}

function first_prices( string $list ): mixed {
	/**
	 * @param array $prices
	 * @param int   $id
	 */
	return apply_filters_deprecated( "spellings_prices_first_{$list}", [ [ 12, 14 ], 1 ], '2.0' );
}

function first_title( string $field ): string {
	/** @param string $title */
	return apply_filters( "spellings_title_{$field}", 'Sale' );
}
