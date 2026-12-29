<?php // add_filter() to a filter that is applied without a value

namespace Hooks\Names\FilterAppliedWithoutAValue;

// add_filter to a filter applied without a value
add_filter( 'filter_applied_without_a_value', function ( string $value ) {
	return $value;
} );

// last: without a value its templated return type is never, and the code after it is not analyzed
apply_filters( 'filter_applied_without_a_value' ); // error: TooFewArguments "expecting value"
