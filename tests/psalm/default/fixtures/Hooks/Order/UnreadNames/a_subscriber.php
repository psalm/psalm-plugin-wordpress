<?php // A hook whose name stands elsewhere in the file that fires it is neither unknown nor only of the other kind

namespace Hooks\Order\UnreadNames;

did_action( 'unread_names_pattern_paid' );
did_action( 'unread_names_outer_paid' );
did_action( 'unread_names_loop' );
did_action( 'unread_names_property' );
did_action( 'unread_names_method' );
did_action( 'unread_names_branch' );
did_action( 'unread_names_constant' );
did_action( 'unread_names_order_formatted' );
did_action( 'unread_names_literal' ); // error: HookNotFound "Hook "unread_names_literal" is a filter not an action"

add_action( 'unread_names_loop', function ( int $id ): void {} );
add_action( 'unread_names_looop', function ( int $id ): void {} ); // error: HookNotFound "Hook "unread_names_looop" not found"

add_action( 'unread_names_order_formatted', function ( int $id ): void {} );
add_action( 'unread_names_order_fromatted', function ( int $id ): void {} ); // error: HookNotFound "Hook "unread_names_order_fromatted" not found"

add_action( 'unread_names_cleanup', function (): void {} );
add_action( 'unread_names_clenaup', function (): void {} ); // error: HookNotFound "Hook "unread_names_clenaup" not found"

// only the analysis knows that the notices are for these hooks
add_action( 'unread_names_old', function ( int $id ): void {} );
add_action( 'unread_names_notice', function ( int $id ): void {} );
add_action( 'unread_names_closed', function ( int $id ): void {} ); // error: DeprecatedHook "Hook "unread_names_closed" is deprecated"

// nothing is known about the callbacks: one without a return type is fine, as for an unknown hook
add_filter( 'unread_names_test_plugins', [ Checks::class, 'plugins' ], 10, 2 );
add_filter( 'unread_names_test_closure', fn( $value ): mixed => $value );
add_filter( 'unread_names_tset_plugins', [ Checks::class, 'plugins' ], 10, 2 ); // error: HookNotFound "Hook "unread_names_tset_plugins" not found"

final class Checks {
	/**
	 * @param bool $value
	 * @param array $plugins
	 */
	public static function plugins( $value, $plugins ) { // error: MissingReturnType
		return $value && $plugins !== [];
	}
}
