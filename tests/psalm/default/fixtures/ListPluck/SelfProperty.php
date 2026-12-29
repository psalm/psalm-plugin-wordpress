<?php // wp_list_pluck() resolves `self` in the type of a property

namespace ListPluck\SelfProperty;

use function Psalm\Testing\assertType;

class Row {
	/** @var self|null */
	public $parent;
	/** @var static|null */
	public $sibling;
	public int $id = 1;
}

final class ChildRow extends Row {}

/** @return list<ChildRow> */
function rows(): array { return []; }

foreach ( wp_list_pluck( rows(), 'parent' ) as $parent ) {
	if ( $parent ) {
		echo $parent->id;
	}
}

$siblings = wp_list_pluck( rows(), 'sibling' );
assertType( 'list<mixed>', $siblings );
