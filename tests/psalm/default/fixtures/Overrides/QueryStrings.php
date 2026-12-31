<?php // wp_parse_args() takes query strings, and get_terms() still takes the taxonomy first

namespace Overrides\QueryStrings;

use function Psalm\Testing\assertType;

get_comments( 'post_id=1' );
get_pages( 'sort_column=menu_order' );
get_terms( 'taxonomy=category' );
get_users( 'role=editor' );
paginate_comments_links( 'prev_text=Back' );
wp_count_terms( 'taxonomy=category' );
wp_list_comments( 'type=pingback' );

get_terms( 'category', 'hide_empty=0' );
wp_count_terms( 'category' );
wp_count_terms( 'category', 'hide_empty=0' );
wp_count_terms( 'category', [ 'hide_empty' => false ] );

/** @param array<string, mixed> $args */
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
	assertType('mixed', get_users( 'fields=ID' ));
	assertType('mixed', get_comments( 'co%75nt=1' ));
	assertType('array<int, \WP_Comment>', get_comments( 'search=count' ));
	assertType('\WP_Error|list<int>', get_terms( [ 'taxonomy' => 'category', 'fields' => 'ids' ] ));
	assertType('\WP_Error|list<int>', get_terms( [ 'taxonomy' => 'category', 'fields' => 'ids' ], [] ));
}

// `$deprecated` may be empty, and then WordPress reads the first argument
function legacy( bool $legacy ): void {
	assertType('mixed', get_terms( $legacy ? 'category' : 'taxonomy=category&fields=ids', $legacy ? [ 'hide_empty' => false ] : [] ));
	assertType('\WP_Error|array<int, \WP_Term>', get_terms( $legacy ? 'category' : 'taxonomy=category', $legacy ? [ 'hide_empty' => false ] : [] ));
}

/** @param array<array-key, mixed>|null $links */
function without_string( ?array $links ): void {}

// a query string keeps the string in the conditional return type of the stubs
without_string( paginate_comments_links( 'echo=0' ) ); // error: PossiblyInvalidArgument "Argument 1 of Overrides\QueryStrings\without_string"

wp_count_terms( [ 'hide_emtpy' => true ] ); // error: InvalidArgument "extra key 'hide_emtpy'"
get_terms( [ 'hide_emtpy' => true ] ); // error: InvalidArgument "extra key 'hide_emtpy'"
get_terms( 5 ); // error: InvalidArgument "Argument 1 of get_terms"
get_users( 5 ); // error: InvalidArgument "Argument 1 of get_users"
