<?php // A callback takes an argument by reference if the array of do_action_ref_array() has one

namespace Hooks\Arguments\References;

final class Batch {
	public int $size = 0;

	public function run( string $title, bool $skip ): void {
		do_action_ref_array( 'references_run', array( &$this ) );
		do_action_deprecated( 'references_old_run', array( &$this ), '2.0' );
		do_action_ref_array( 'references_values', array( $this ) );

		/** @param bool $skip */
		do_action( 'references_skip', $skip );

		/** @param bool $skip */
		do_action( 'references_both', $skip );
		do_action_ref_array( 'references_both', array( &$skip ) );
		do_action( 'references_both', true );

		echo (string) apply_filters_ref_array( 'references_title', array( $title, &$skip ) );
		echo (string) apply_filters_ref_array( 'references_this', array( $title, &$this ) );
	}
}

function resize( Batch &$batch ): void {
	$batch->size = 5;
}

add_action( 'references_run', 'Hooks\Arguments\References\resize' );
add_action( 'references_run', resize( ... ) );
add_action( 'references_old_run', 'Hooks\Arguments\References\resize' ); // error: DeprecatedHook
add_action( 'references_values', 'Hooks\Arguments\References\resize' ); // error: CallableByReferenceMismatch

function skip( bool &$skip ): void {
	$skip = true;
}

add_action( 'references_both', 'Hooks\Arguments\References\skip' );
add_action( 'references_skip', 'Hooks\Arguments\References\skip' ); // error: CallableByReferenceMismatch

add_filter( 'references_title', function ( string $title, bool &$skip ): string {
	$skip = true;
	return $title;
}, 10, 2 );

// PHP warns: a filter gets $this as a value
add_filter( 'references_this', function ( string $title, Batch &$batch ): string { // error: CallableByReferenceMismatch
	return $title . (string) $batch->size;
}, 10, 2 );

// the hooks of WordPress
add_action( 'pre_get_posts', function ( \WP_Query &$query ): void {
	$query->set( 'posts_per_page', 5 );
} );
add_action( 'pre_get_posts', function ( &$query ): void {
	$query->set( 'posts_per_page', 5 );
} );
add_action( 'pre_get_posts', function ( \WP_Term &$term ): void {} ); // error: InvalidArgument
add_filter( 'posts_where', function ( string $where, \WP_Query &$query ): string { // error: CallableByReferenceMismatch
	return $query->is_main_query() ? $where : '';
}, 10, 2 );
