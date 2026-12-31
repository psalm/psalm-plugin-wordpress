<?php // A file that names the replacement uses the old hook on purpose. Its callback is still checked

namespace Hooks\DeprecatedInCore\NextToTheReplacement;

add_filter( 'allowed_block_types_all', '__return_true' );
add_filter( 'allowed_block_types', '__return_true' );
// the value can be a bool, so it can be replaced without reading it
add_filter( 'allowed_block_types', '__return_false', 10, 0 );
add_filter( 'allowed_block_types', fn (): int => 1 ); // error: InvalidScalarArgument
