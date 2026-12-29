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

// a string index field may still give an int key
/** @return list<array{id: string, name: string}> */
function string_rows(): array { return [ [ 'id' => '42', 'name' => 'Ann' ] ]; }

$names = wp_list_pluck( string_rows(), 'name', 'id' );
foreach ( $names as $key => $name ) {
	if ( is_int( $key ) ) {
		echo $key + 1, $name;
	}
}
assertType( 'array<string, string>', $names );

// a row of unknown keys may lack the index field, but its value is not null
/** @return list<array<string, string>> */
function general_rows(): array { return []; }

$names = wp_list_pluck( general_rows(), 'name', 'id' );
assertType( 'array<int|string, string>', $names );
