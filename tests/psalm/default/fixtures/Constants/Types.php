<?php // WordPress constants have types, and get_post() accepts only its output modes

namespace Constants\Types;

use function Psalm\Testing\assertType;

// constant types
$array_a = ARRAY_A;
$hour = HOUR_IN_SECONDS;
$ep_all = EP_ALL;
$petabyte = PB_IN_BYTES;
$yottabyte = YB_IN_BYTES;
$debug_log = WP_DEBUG_LOG;
$debug_display = WP_DEBUG_DISPLAY;
$abspath = ABSPATH;
assertType( "'ARRAY_A'", $array_a );
assertType( '3600', $hour );
assertType( '8191', $ep_all );
assertType( '1125899906842624', $petabyte );
assertType( '1.2089258196146292E+24', $yottabyte );
assertType( 'bool|non-falsy-string', $debug_log );
assertType( 'bool|null', $debug_display );
assertType( 'string', $abspath );

// get_post with OBJECT_K
$post = get_post( 1, OBJECT_K ); // error: InvalidArgument "but 'OBJECT_K' provided"
