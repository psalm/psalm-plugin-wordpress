<?php // WP_Term and WP_Query allow properties of their own

namespace MagicProperties\Dynamic;

use function Psalm\Testing\assertType;

// a common way to build a tree of terms
function tree( \WP_Term $term, \WP_Term $child ): void {
	$term->children = array( $child );
	$term->extra[] = $child; // error: MixedArrayAssignment
}

function flag( \WP_Query $query ): void {
	$query->is_offline = true;
}

function read_elsewhere( \WP_Term $term, \WP_Query $query ): mixed {
	return array( $term->children, $query->is_offline );
}

// the assigned type is known, also after a check for the property
function guarded_term( \WP_Term $term, \WP_Term $child ): void {
	if ( isset( $term->children ) ) {
		$term->children = array( $child );
		$children = $term->children;
		assertType( 'list{\WP_Term}', $children );
	}
}

function guarded_query( \WP_Query $query ): void {
	if ( property_exists( $query, 'is_offline' ) ) {
		$query->is_offline = true;
		$offline = $query->is_offline;
		assertType( 'true', $offline );
	}
}

// no __set() is made up
function has_setter( \WP_Query $query ): string {
	if ( method_exists( $query, '__set' ) ) {
		return 'magic';
	}

	return 'plain';
}

// the documented properties and the methods stay checked
function documented( \WP_Term $term, \WP_Query $query ): void {
	$term_id = $term->term_id;
	$count = $query->post_count;
	$data = $term->data;
	assertType( 'int', $term_id );
	assertType( 'object', $data );
	assertType( 'int', $count );

	$term->term_id = 'x'; // error: InvalidPropertyAssignmentValue "term_id"
	$query->post_count = array(); // error: InvalidPropertyAssignmentValue "post_count"
	$term->to_aray(); // error: UndefinedMethod "WP_Term::to_aray"
	\WP_Term::$cache = array(); // error: UndefinedPropertyAssignment "Static property WP_Term::$cache"
}

// a child allows them too, and may declare a __set() of its own
class Book_Query extends \WP_Query {
	public function mark(): void {
		$this->is_offline = true;
	}
}

final class Recorded_Query extends Book_Query {
	public function __set( string $name, mixed $value ): void {}
}

function flag_child( Book_Query $query ): void {
	$query->is_offline = true;
}
