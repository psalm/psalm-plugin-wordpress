<?php // wp_parse_args() merges array shapes, the passed values win over the defaults

namespace ParseArgs\KnownKeys;

use function Psalm\Testing\assertType;

// passed value wins over a default
$result = wp_parse_args( [ 'foo' => 'passed' ], [ 'foo' => 'default', 'bar' => 1 ] );
assertType( "array{bar: 1, foo: 'passed'}", $result );

// optional key is a union with the default
/** @return array{foo?: int} */
function optional_options(): array { return []; }

$result = wp_parse_args( optional_options(), [ 'foo' => 'default' ] );
assertType( "array{foo: 'default'|int}", $result );

// union of shapes
/** @return array{a: int}|array{b: int} */
function union_options(): array { return [ 'a' => 1 ]; }

$result = wp_parse_args( union_options(), [ 'a' => 'x', 'b' => 'y' ] );
assertType( "array{a: 'x', b: int}|array{a: int, b: 'y'}", $result );

// named arguments in reverse order
$result = wp_parse_args( defaults: [ 'foo' => 'default' ], args: [ 'foo' => 'passed' ] );
assertType( "array{foo: 'passed'}", $result );

// passed value of a wrong type
function takes_string( string $value ): void {}

$result = wp_parse_args( [ 'foo' => 1 ], [ 'foo' => 'default' ] );
takes_string( $result['foo'] ); // error: InvalidScalarArgument "expects string, but 1 provided"
