<?php // wp_list_pluck() takes the keys from the index key

namespace ListPluck\IndexKeys;

use function Psalm\Testing\assertType;

// a nullable index field adds int keys
/** @return list<array{slug: ?string, id: int}> */
function rows(): array { return []; }

$ids = wp_list_pluck( rows(), 'id', 'slug' );
assertType( 'array<int|string, int>', $ids );

// an @property index field adds int keys
/** @property-read string $key */
final class Row {
	public int $id = 1;

	public function __get( string $name ): string { return $name; }
}

/** @return list<Row> */
function magic_rows(): array { return []; }

$ids = wp_list_pluck( magic_rows(), 'id', 'key' );
assertType( 'array<int|string, int>', $ids );
