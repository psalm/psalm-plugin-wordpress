<?php // The filter of a named shortcode can remove the default attributes

namespace Stubs\ShortcodeFilter;

use function Psalm\Testing\assertType;

$box = shortcode_atts( [ 'size' => 42 ], [], 'box' );
assertType( 'array<array-key, mixed>', $box );
if ( ! $box ) {
	echo 'disabled';
}
