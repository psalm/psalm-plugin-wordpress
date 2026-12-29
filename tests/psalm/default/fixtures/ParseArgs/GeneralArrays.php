<?php // wp_parse_args() keeps the rest types of general arrays and the keys it cannot rule out

namespace ParseArgs\GeneralArrays;

use function Psalm\Testing\assertType;

// no defaults
$result = wp_parse_args( [ 5 => 'a' ] );
assertType( "array{5: 'a'}", $result );

// empty defaults keep numeric keys
$result = wp_parse_args( [ 5 => 'a' ], [] );
assertType( "array{5: 'a'}", $result );

// possibly empty defaults may keep numeric keys
/** @return array{0?: int} */
function numeric_defaults(): array { return []; }

$result = wp_parse_args( [ 5 => 'a' ], numeric_defaults() );
assertType( "non-empty-array<int<0, max>, 'a'|int>", $result );

// general array args
/** @return array<string, int> */
function general_options(): array { return []; }

$result = wp_parse_args( general_options(), [ 'foo' => 'default' ] );
assertType( "array{foo: 'default'|int, ...<string, int>}", $result );

// int keyed rest of the defaults leaves a string key alone
/** @return array{foo?: string} */
function string_options(): array { return []; }
/** @return array<int, int> */
function int_defaults(): array { return []; }

$result = wp_parse_args( string_options(), int_defaults() );
assertType( 'array{foo?: string, ...<int, int>}', $result );

// literal keys of the args cannot overwrite another default
/** @return array<'bar'|'baz', int> */
function literal_options(): array { return []; }

$result = wp_parse_args( literal_options(), [ 'foo' => 'x' ] );
assertType( "array{foo: 'x', ...<'bar'|'baz', int>}", $result );
