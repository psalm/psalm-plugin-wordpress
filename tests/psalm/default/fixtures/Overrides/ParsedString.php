<?php // wp_parse_str() writes an array to a variable of any type

namespace Overrides\ParsedString;

use function Psalm\Testing\assertType;

wp_parse_str( 'a=1', $undefined );
assertType( 'array<int|string, array|string>', $undefined );

$defined = null;
wp_parse_str( 'a=1', $defined );
assertType( 'array<int|string, array|string>', $defined );

wp_parse_str( [], $wrong ); // error: InvalidArgument "Argument 1 of wp_parse_str"
