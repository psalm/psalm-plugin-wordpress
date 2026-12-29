<?php // add_action() and add_filter() return true, do_action() returns nothing

namespace Hooks\ReturnTypes;

use function Psalm\Testing\assertType;

$action = add_action( 'return_types_saved', '__return_null' );
$filter = add_filter( 'return_types_title', '__return_empty_string' );
assertType( 'true', $action );
assertType( 'true', $filter );

apply_filters( 'return_types_title', 'a' );
$done = do_action( 'return_types_saved' ); // error: AssignmentToVoid
$done = do_action_ref_array( 'return_types_saved', [ 1 ] ); // error: AssignmentToVoid
