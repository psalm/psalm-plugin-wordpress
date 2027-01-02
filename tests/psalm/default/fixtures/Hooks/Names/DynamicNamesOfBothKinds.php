<?php // The variable part of a dynamic name has another name where the filter is fired

namespace Hooks\Names\DynamicNamesOfBothKinds;

use function Psalm\Testing\assertType;

function panels( string $slot, string $area ): void {
	/** @param int $id */
	do_action( "both_dynamic_{$slot}", 1 );
	/** @param string $html */
	apply_filters( "both_dynamic_{$area}", 'a' );
	/** @param int $id */
	do_action( "one_dynamic_{$slot}", 1 );
}

function listen( string $slot, string $area, string $location ): void {
	add_filter( "both_dynamic_{$slot}", fn( string $html ): string => $html );
	add_filter( "both_dynamic_{$slot}", function ( $html ): mixed {
		assertType( 'mixed', $html );
		return $html;
	} );
	add_filter( "both_dynamic_{$location}", fn( array $html ): array => $html );
	// only an action can have this name
	add_filter( "one_dynamic_{$slot}", function ( $id ): void { echo $id + 1; } );
	add_filter( "one_dynamic_{$slot}", fn( array $id ): array => $id ); // error: InvalidArgument "expects callable[impure](int)"
	add_filter( "both_dynamic_{$area}", fn( array $html ): array => $html ); // error: InvalidArgument "expects callable[impure](string):string"
	add_action( "both_dynamic_{$slot}", function ( array $id ): void {} ); // error: InvalidArgument "expects callable[impure](int)"
}

// the core has the action edit_{$taxonomy} and the filter edit_{$field}, and both kinds of manage_{...}_custom_column.
// The name does not say which one is meant, so the callback is not checked.
function rename_link( string $link, int|string $id, string $text ): string {
	return $link . $id . $text;
}
foreach ( [ 'post_link', 'comment_link' ] as $suffix ) {
	add_filter( 'edit_' . $suffix, 'Hooks\Names\DynamicNamesOfBothKinds\rename_link', 10, 3 );
}

function show_id( string $column, int $id ): void {
	echo $column, $id;
}
foreach ( [ 'posts', 'pages' ] as $screen ) {
	add_filter( "manage_{$screen}_custom_column", 'Hooks\Names\DynamicNamesOfBothKinds\show_id', 10, 2 );
	add_filter( "manage_{$screen}_custom_column", function ( $column, $request ): void {
		assertType( 'string', $column );
		assertType( 'mixed', $request );
	}, 10, 2 );
}
add_filter( 'manage_book_posts_custom_column', 'Hooks\Names\DynamicNamesOfBothKinds\show_id', 10, 2 );
add_filter( 'manage_book_posts_columns', 'Hooks\Names\DynamicNamesOfBothKinds\show_id', 10, 2 ); // error: InvalidArgument "expects callable[impure](array<array-key, string>)"

function flush_term( int $term_id, int $tt_id, array $args ): void {
	echo $term_id, $tt_id, count( $args );
}
function render_column( string $output, string $column, int $term_id ): string {
	return $output . $column . $term_id;
}
function listen_core( string $taxonomy ): void {
	add_filter( "edit_{$taxonomy}", 'Hooks\Names\DynamicNamesOfBothKinds\flush_term', 10, 3 );
	add_action( "manage_{$taxonomy}_custom_column", 'Hooks\Names\DynamicNamesOfBothKinds\render_column', 10, 3 );
	add_filter( "manage_{$taxonomy}_custom_column", 'Hooks\Names\DynamicNamesOfBothKinds\render_documented', 10, 3 );
}
/**
 * @param string $output
 * @param string $column
 * @param string $term_id
 * @return string
 */
function render_documented( $output, $column, $term_id ) {
	return $output . $column . $term_id;
}
add_action( 'manage_genre_custom_column', 'Hooks\Names\DynamicNamesOfBothKinds\render_column', 10, 3 );
add_filter( 'manage_genre_custom_column', function ( $output, $column, $term_id ): mixed {
	assertType( 'string', $output );
	assertType( 'mixed', $column );
	assertType( 'int', $term_id ); // only the filter passes it
	return $output;
}, 10, 3 );

// the core has rest_insert_{$this->post_type} and rest_insert_{$this->taxonomy}
function listen_rest( string $post_type, string $taxonomy, string $name ): void {
	add_action( "rest_insert_{$post_type}", function ( $post ): void { echo $post->ID; } );
	add_action( "rest_insert_{$taxonomy}", function ( $term ): void { echo $term->term_id; } );
	add_action( "rest_insert_{$name}", function ( \WP_Post $post ): void {} );
	add_action( "rest_insert_{$name}", function ( \WP_Term $term ): void {} );
}
add_action( 'rest_insert_genre', function ( \WP_Term $term ): void {} );
add_action( 'rest_insert_post', function ( \WP_Term $term ): void {} ); // error: InvalidArgument "expects callable[impure](WP_Post)"

// the core has this action, and a filter pre_{$field} that matches its name
add_filter( 'pre_get_posts', function ( $query ) {
	$query->set( 'posts_per_page', 5 );
	return $query;
} );
add_filter( 'pre_get_posts', fn( array $query ): array => $query ); // error: InvalidArgument "expects callable[impure](WP_Query"
