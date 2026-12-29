<?php // wp_parse_args() of a string or an object gives an unknown array

namespace ParseArgs\UnreadableArgs;

use function Psalm\Testing\assertType;

// string args
$result = wp_parse_args( 'foo=passed', [ 'foo' => 'default' ] );
assertType( 'array<array-key, mixed>', $result );

// object args
$result = wp_parse_args( new \stdClass(), [ 'foo' => 'default' ] );
assertType( 'array<array-key, mixed>', $result );

// string args without defaults
$result = wp_parse_args( 'foo=passed' );
assertType( 'array<array-key, mixed>', $result );
