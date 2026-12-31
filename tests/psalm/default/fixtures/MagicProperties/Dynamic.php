<?php // WP_Term and WP_Query allow properties of their own

namespace MagicProperties\Dynamic;

use function Psalm\Testing\assertType;

// a common way to build a tree of terms
function tree( \WP_Term $term, \WP_Term $child ): mixed {
	$term->children = array( $child );

	return $term->children;
}

function flag( \WP_Query $query ): mixed {
	$query->is_offline = true;

	return $query->is_offline;
}

// the documented properties and the methods stay checked
function documented( \WP_Term $term, \WP_Query $query ): void {
	$term_id = $term->term_id;
	$found = $query->found_posts;
	assertType( 'int', $term_id );
	assertType( 'int<0, max>', $found );

	$term->term_id = 'x'; // error: InvalidPropertyAssignmentValue "term_id"
	$query->found_posts = array(); // error: InvalidPropertyAssignmentValue "found_posts"
	$term->to_aray(); // error: UndefinedMethod "WP_Term::to_aray"
}

// WP_Query has no __set() in WordPress, so a child may declare its own, which overrides nothing
final class TypedName extends \WP_Query {
	/** @param mixed $value */
	public function __set( string $name, $value ) {}
}

final class UntypedParams extends \WP_Query {
	/**
	 * @param string $key
	 * @param mixed $value
	 */
	public function __set( $key, $value ): void {}
}

final class TypedParams extends \WP_Query {
	public function __set( string $name, mixed $value ): void {}
}

function child_with_set( TypedParams $query ): mixed {
	$query->is_offline = true;

	return $query->is_offline;
}
