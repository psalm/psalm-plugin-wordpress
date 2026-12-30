<?php // get_queried_object() returns another class for every kind of page

namespace Overrides\QueriedObject;

use function Psalm\Testing\assertType;

function has_taxonomy(): bool {
	$object = get_queried_object();

	return null !== $object && 'genre' === $object->taxonomy;
}

function term_name(): string {
	$object = get_queried_object();
	if ( $object instanceof \WP_Term ) {
		$name = $object->name;
		assertType( 'string', $name );

		return $name;
	}

	return '';
}

// a search page has none
function without_check(): bool {
	return 'genre' === get_queried_object()->taxonomy; // error: PossiblyNullPropertyFetch
}
