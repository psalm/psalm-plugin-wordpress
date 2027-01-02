<?php // A notice or a tag for a dynamic name belongs to the invocations with this name

namespace Hooks\DeprecatedInvocations\DynamicNames;

function change( string $status ): void {
	/** @deprecated 2.0 */
	do_action( "invocations_dynamic_{$status}", 1 );
	_deprecated_hook( "invocations_dynamic_{$status}", '2.0' );

	/** @deprecated 2.0 */
	do_action( "invocations_tagged_{$status}", 1 );
}

add_action( 'invocations_dynamic_paid', function ( int $id ): void {} ); // error: DeprecatedHook "Hook "invocations_dynamic_paid" is deprecated"
add_action( 'invocations_tagged_paid', function ( int $id ): void {} ); // error: DeprecatedHook "Hook "invocations_tagged_paid" is deprecated"
