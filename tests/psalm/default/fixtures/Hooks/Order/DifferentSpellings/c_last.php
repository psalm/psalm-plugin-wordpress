<?php // The other hooks with the names of a_first.php

namespace Hooks\Order\DifferentSpellings;

function last_label( string $field ): string {
	/**
	 * @param string $label
	 * @param int    $id
	 */
	return apply_filters( "spellings_prices_first_{$field}", 'Sale', 1 );
}

function last_prices( string $list ): mixed {
	/**
	 * @param array $prices
	 * @param int   $id
	 */
	return apply_filters_deprecated( "spellings_label_first_{$list}", [ [ 12, 14 ], 1 ], '2.0' );
}

function last_title( string $name ): string {
	/** @param string $title */
	return apply_filters( "spellings_title_{$name}", 'Sale' );
}
