<?php // WP_Query::$posts is read directly or checked for null

// psalm-tester: requires php-stubs/wordpress-stubs ^7

namespace WpQuery\Posts;

use function Psalm\Testing\assertType;

function read( \WP_Query $query ): int {
	foreach ( $query->posts as $post ) {
		echo $post instanceof \WP_Post ? $post->post_title : $post;
	}
	$first = $query->posts[0];
	assertType( '\WP_Post|int', $first );
	return count( $query->posts );
}

final class Book_Query extends \WP_Query {
	public function total(): int {
		return count( $this->posts );
	}
}

// checks for null are not redundant
function check( \WP_Query $query ): void {
	foreach ( $query->posts ?? [] as $post ) {
		echo $post instanceof \WP_Post ? $post->post_title : $post;
	}
	if ( null === $query->posts ) {
		return;
	}
}

function check_type( \WP_Query $query ): void {
	if ( is_array( $query->posts ) ) {
		echo count( $query->posts );
	}
}

// $post is null when there is no post
function show_title( \WP_Query $query ): void {
	echo $query->post->post_title; // error: PossiblyNullPropertyFetch
}
