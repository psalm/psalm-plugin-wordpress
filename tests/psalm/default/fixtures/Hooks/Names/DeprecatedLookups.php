<?php // has_filter() is how a plugin finds out whether somebody still uses a deprecated hook

namespace Hooks\Names\DeprecatedLookups;

apply_filters_deprecated( 'deprecated_lookups_price', [ 1 ], '2.0' );

if ( has_filter( 'deprecated_lookups_price' ) || has_action( 'deprecated_lookups_price' ) ) {
	echo 'the old hook is still used';
}

// only the marker names this hook
if ( has_filter( 'deprecated_lookups_total' ) || has_action( 'deprecated_lookups_total' ) ) {
	_deprecated_hook( 'deprecated_lookups_total', '2.0' );
}

// the marker does not say whether it is an action or a filter
did_action( 'deprecated_lookups_total' ); // error: DeprecatedHook "Hook "deprecated_lookups_total" is deprecated"

// the callback of somebody else, who chose the hook
remove_filter( 'deprecated_lookups_price', '__return_zero' );

add_filter( 'deprecated_lookups_price', fn( int $price ): int => $price ); // error: DeprecatedHook "Hook "deprecated_lookups_price" is deprecated"
add_filter( 'deprecated_lookups_total', '__return_true' ); // error: DeprecatedHook "Hook "deprecated_lookups_total" is deprecated"
