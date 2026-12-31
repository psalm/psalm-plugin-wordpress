<?php // A project can fire an action and a filter of the same name

namespace Hooks\Names\BothKinds;

use function Psalm\Testing\assertType;

/** @param array<array-key, string> $panels */
$panels = apply_filters( 'both_kinds_panels', array( 'setup', 'fields' ) ); // error: HookNameCollision "Hook "both_kinds_panels" is also an action"
assertType( 'array<array-key, string>', $panels );
foreach ( $panels as $panel ) {
	echo $panel;
}
do_action( 'both_kinds_panels', 'form' ); // error: HookNameCollision "Hook "both_kinds_panels" is also a filter, and WordPress runs the callbacks of both. Use another name"

// the other order
do_action( 'both_kinds_tabs', 'form' ); // error: HookNameCollision "Hook "both_kinds_tabs" is also a filter"
/** @param array<array-key, string> $tabs */
$tabs = apply_filters( 'both_kinds_tabs', array( 'setup', 'fields' ) ); // error: HookNameCollision "Hook "both_kinds_tabs" is also an action, and WordPress runs the callbacks of both. Use another name"
assertType( 'array<array-key, string>', $tabs );

// only a filter in WordPress
do_action( 'wp_audio_extensions' ); // error: HookNameCollision "Hook "wp_audio_extensions" is also a filter, and WordPress runs the callbacks of both. Use another name"

// the old name of an action that got a new one
do_action_deprecated( 'both_kinds_old', array(), '2.0' );

// a dynamic name says too little
function fire( string $name ): void {
	apply_filters( "both_kinds_{$name}_dynamic", 'a' );
	do_action( 'both_kinds_order_dynamic' );
}
