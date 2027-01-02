<?php // get_permalink() takes a numeric string, and keeps the return type of the stubs

namespace Overrides\PermalinkOfNumericString;

use function Psalm\Testing\assertType;

/**
 * @param numeric-string $id
 * @param \WP_Post|numeric-string $post_or_string
 */
function permalinks( int $number, string $id, \WP_Post $post, \WP_Post|int $post_or_id, $post_or_string ): void {
	$of_number = get_permalink( $number );
	$of_string = get_permalink( $id );
	$of_post = get_permalink( $post );
	$of_either = get_permalink( $post_or_id );
	$of_either_string = get_permalink( $post_or_string );
	assertType( 'false|string', $of_number );
	assertType( 'false|string', $of_string );
	assertType( 'string', $of_post );
	assertType( 'false|string', $of_either );
	assertType( 'false|string', $of_either_string );
}

// a check of the page is enough
function current(): string {
	return is_singular() ? get_permalink( get_queried_object() ) : ''; // error: PossiblyNullArgument "Argument 1 of get_permalink", ArgumentTypeCoercion "Argument 1 of get_permalink"
}
