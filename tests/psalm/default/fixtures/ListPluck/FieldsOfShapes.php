<?php // wp_list_pluck() reads the fields of array shapes

namespace ListPluck\FieldsOfShapes;

use function Psalm\Testing\assertType;

// an optional shape field may be null
/** @return list<array{id: int, name?: string}> */
function rows(): array { return []; }

$names = wp_list_pluck( rows(), 'name' );
assertType( 'list<null|string>', $names );

// a shape of rows keeps its keys
$ids = wp_list_pluck( [ 'a' => [ 'id' => 1 ], 'b' => [ 'id' => 'x' ] ], 'id' );
assertType( "array{a: 1, b: 'x'}", $ids );
