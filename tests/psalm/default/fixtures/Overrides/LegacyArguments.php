<?php // wp_parse_args() takes query strings, and get_terms() still takes the taxonomy first

namespace Overrides\LegacyArguments;

use function Psalm\Testing\assertType;

get_comments( 'post_id=1' ); // error: LegacyArguments "Pass the arguments of get_comments() as an array, not as a string"
get_pages( 'sort_column=menu_order' ); // error: LegacyArguments "Pass the arguments of get_pages() as an array, not as a string"
get_terms( 'taxonomy=category' ); // error: LegacyArguments "Pass the arguments of get_terms() as an array, not as a string"
get_users( 'role=editor' ); // error: LegacyArguments "Pass the arguments of get_users() as an array, not as a string"
paginate_comments_links( 'prev_text=Back' ); // error: LegacyArguments "Pass the arguments of paginate_comments_links() as an array, not as a string"
wp_count_terms( 'taxonomy=category' ); // error: LegacyArguments "Pass the arguments of wp_count_terms() as an array, not as a string"
wp_list_comments( 'type=pingback' ); // error: LegacyArguments "Pass the arguments of wp_list_comments() as an array, not as a string"

get_terms( 'category', 'hide_empty=0' ); // error: LegacyArguments "Pass the taxonomy of get_terms() in the array of arguments: get_terms( [ 'taxonomy' => ... ] )"
wp_count_terms( 'category' ); // error: LegacyArguments "Pass the taxonomy of wp_count_terms() in the array of arguments: wp_count_terms( [ 'taxonomy' => ... ] )"
wp_count_terms( 'category', 'hide_empty=0' ); // error: LegacyArguments "Pass the taxonomy of wp_count_terms() in the array of arguments: wp_count_terms( [ 'taxonomy' => ... ] )"
wp_count_terms( 'category', [ 'hide_empty' => false ] ); // error: LegacyArguments "Pass the taxonomy of wp_count_terms() in the array of arguments: wp_count_terms( [ 'taxonomy' => ... ] )"

/** @param array{number?: int}|string $either */
function other_calls( string $taxonomy, int $id, $either, array $args ): void {
	get_terms( $taxonomy, $args ); // error: LegacyArguments "Pass the taxonomy of get_terms()"
	get_terms( "child_of=$id" ); // error: LegacyArguments "Pass the arguments of get_terms() as an array"
	get_terms( deprecated: [ 'hide_empty' => false ], args: 'category' ); // error: LegacyArguments "Pass the taxonomy of get_terms()"
	get_terms( [ 'taxonomy' => 'category' ], [ 'hide_empty' => false ] ); // error: LegacyArguments "Pass the taxonomy of get_terms()"
	wp_list_comments( [ 'style' => 'ol' ], get_comments( [ 'post_id' => 1 ] ) );
	wp_list_comments( [ 'style' => 'ol' ], [ new \WP_Comment( new \stdClass() ) ] );
	get_users( $either );
	get_users( '' );
	get_users( ...[ 'role=editor' ] );
	array_map( get_users( ... ), [] );
}

/**
 * @param array<string, mixed> $args
 *
 * @psalm-suppress LegacyArguments
 */
function results( array $args ): void {
	assertType('\WP_Error|array<int, \WP_Term>', get_terms( 'category' ));
	assertType('\WP_Error|array<int, \WP_Term>', get_terms( 'category', [ 'hide_empty' => false ] ));
	assertType('\WP_Error|array<int, \WP_Term>', get_terms( 'category', [] ));
	assertType('array<int, \WP_Comment>', get_comments( 'post_id=1' ));
	assertType('array<int, \WP_User>', get_users( 'role=editor' ));
	assertType('mixed', get_terms( 'category', [ 'fields' => 'ids' ] ));
	assertType('mixed', get_terms( 'category', [ 'count' => true ] ));
	assertType('mixed', get_terms( 'category', 'fields=ids' ));
	assertType('mixed', get_terms( 'category', $args ));
	assertType('mixed', get_terms( 'fields=names' ));
	assertType('mixed', get_comments( 'count=1' ));
	assertType('array<int, mixed>', get_users( 'fields=ID' ));
	assertType('mixed', get_comments( 'co%75nt=1' ));
	assertType('array<int, \WP_Comment>', get_comments( 'search=count' ));
	assertType('\WP_Error|list<int>', get_terms( [ 'taxonomy' => 'category', 'fields' => 'ids' ] ));
	assertType('\WP_Error|list<int>', get_terms( [ 'taxonomy' => 'category', 'fields' => 'ids' ], [] ));
}

/**
 * `$deprecated` may be empty, and then WordPress reads the first argument.
 *
 * @psalm-suppress LegacyArguments
 */
function legacy( bool $legacy ): void {
	assertType('mixed', get_terms( $legacy ? 'category' : 'taxonomy=category&fields=ids', $legacy ? [ 'hide_empty' => false ] : [] ));
	assertType('\WP_Error|array<int, \WP_Term>', get_terms( $legacy ? 'category' : 'taxonomy=category', $legacy ? [ 'hide_empty' => false ] : [] ));
}

/** @param array<array-key, mixed>|null $links */
function without_string( ?array $links ): void {}

// a query string keeps the string in the conditional return type of the stubs
/** @psalm-suppress LegacyArguments */
without_string( paginate_comments_links( 'echo=0' ) ); // error: PossiblyInvalidArgument "Argument 1 of Overrides\LegacyArguments\without_string"

wp_count_terms( [ 'hide_emtpy' => true ] ); // error: InvalidArgument "extra key 'hide_emtpy'"
get_terms( [ 'hide_emtpy' => true ] ); // error: InvalidArgument "extra key 'hide_emtpy'"
get_terms( 5 ); // error: InvalidArgument "Argument 1 of get_terms"
get_users( 5 ); // error: InvalidArgument "Argument 1 of get_users"
