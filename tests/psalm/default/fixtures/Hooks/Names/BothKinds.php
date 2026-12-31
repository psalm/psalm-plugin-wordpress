<?php // A project can fire an action and a filter of the same name

namespace Hooks\Names\BothKinds;

use function Psalm\Testing\assertType;

$panels = apply_filters( 'both_kinds_panels', array( 'setup', 'fields' ) );
assertType( "list{'setup', 'fields'}", $panels );
foreach ( $panels as $panel ) {
	echo $panel;
}
do_action( 'both_kinds_panels', 'form' );

// the other order
do_action( 'both_kinds_tabs', 'form' );
/** @psalm-suppress MixedAssignment */
$tabs = apply_filters( 'both_kinds_tabs', array( 'setup', 'fields' ) );
assertType( 'mixed', $tabs );

// only a filter in WordPress
do_action( 'wp_audio_extensions' );
