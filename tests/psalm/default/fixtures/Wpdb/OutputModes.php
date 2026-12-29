<?php // wpdb::get_results() and get_row() return the type of the output mode

namespace Wpdb\OutputModes;

use function Psalm\Testing\assertType;

$wpdb = new \wpdb( '', '', '', '' );
$sql = $wpdb->prepare( 'SELECT * FROM t WHERE a = %d', 1 );

// get_results for each output mode
$default = $wpdb->get_results( $sql );
$object = $wpdb->get_results( $sql, OBJECT );
$object_k = $wpdb->get_results( $sql, OBJECT_K );
$array_a = $wpdb->get_results( $sql, ARRAY_A );
$array_n = $wpdb->get_results( $sql, ARRAY_N );
assertType( 'list<\stdClass>|null', $default );
assertType( 'list<\stdClass>|null', $object );
assertType( 'array<array-key, \stdClass>|null', $object_k );
assertType( 'list<array<array-key, mixed>>|null', $array_a );
assertType( 'list<array<int, mixed>>|null', $array_n );

// get_row for each output mode
$default = $wpdb->get_row( $sql );
$object = $wpdb->get_row( $sql, OBJECT );
$array_a = $wpdb->get_row( $sql, ARRAY_A );
$array_n = $wpdb->get_row( $sql, ARRAY_N );
assertType( 'null|\stdClass', $default );
assertType( 'null|\stdClass', $object );
assertType( 'array<array-key, mixed>|null', $array_a );
assertType( 'list<mixed>|null', $array_n );
