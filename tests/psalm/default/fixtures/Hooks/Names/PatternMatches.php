<?php // A hook that only may match a pattern takes neither its types nor its deprecation

namespace Hooks\Names\PatternMatches;

final class Price {}

// an empty variable part
function label(): string {
	$suffix = '';
	/** @param string $label The label. */
	return apply_filters( "pattern_matches_label{$suffix}", 'Post' );
}

add_filter( 'pattern_matches_label', fn( string $label, int $id ): string => $label . $id, 10, 2 );

// the id of a script module matches script_module_data_{$module_id} of the core
add_filter( 'script_module_data_@wordpress/interactivity', fn( $data ) => array_merge( $data, [ 'cart' => true ] ) );

// a class name matches get_{$taxonomy} of the core
function cost(): int {
	$hook = 'get_' . Price::class;
	return apply_filters( $hook, 42 );
}

// a value with other characters than the ones of a hook name
function named(): string {
	$name = 'my plugin';
	/** @param string $label The label. */
	return apply_filters( "pattern_matches_name_{$name}", 'Post' );
}

/** @param class-string $class */
function run( string $class ): void {
	do_action( 'pattern_matches_run_' . $class );
}

add_action( 'pattern_matches_run_' . Price::class, function (): void {}, 10, 0 );

// deprecated for one class
final class Legacy {
	public function boot(): void {
		do_action_deprecated( __CLASS__ . '_pattern_matches_old', [], '2.0' );
	}
}

$hook = 'store_pattern_matches_old';
do_action( $hook );
