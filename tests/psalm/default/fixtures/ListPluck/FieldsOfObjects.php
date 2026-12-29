<?php // wp_list_pluck() infers the type of the field of objects and keeps the kind of the list

namespace ListPluck\FieldsOfObjects;

use function Psalm\Testing\assertType;

/** @return list<\WP_Post> */
function posts(): array { return []; }
/** @return array<string, \WP_Post> */
function keyed_posts(): array { return []; }

// an unknown field is mixed
$values = wp_list_pluck( posts(), 'nope' );
assertType( 'list<mixed>', $values );

// a non-literal field is mixed
function field(): string { return 'ID'; }

$values = wp_list_pluck( keyed_posts(), field() );
assertType( 'array<string, mixed>', $values );

// private properties are not read, @property is
/** @property int $magic */
final class Row {
	private string $hidden = '';

	public function __get( string $name ): int { return strlen( $this->hidden . $name ); }
}

/** @return list<Row> */
function rows(): array { return []; }

$hidden = wp_list_pluck( rows(), 'hidden' );
$magic = wp_list_pluck( rows(), 'magic' );
assertType( 'list<mixed>', $hidden );
assertType( 'list<int>', $magic );

// scalar rows are skipped
/** @return list<\WP_Term|int> */
function terms(): array { return []; }

$ids = wp_list_pluck( terms(), 'term_id' );
assertType( 'array<int<0, max>, int>', $ids );
