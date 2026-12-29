<?php // A callback assigned in the call is not the previous value of the variable

// callback assigned in the call (global: string callbacks)
$callback = '__return_empty_string';
add_filter( 'the_content', $callback = 'trim' );

$callback = '__return_empty_';
add_filter( 'the_content', $callback .= 'string' );
