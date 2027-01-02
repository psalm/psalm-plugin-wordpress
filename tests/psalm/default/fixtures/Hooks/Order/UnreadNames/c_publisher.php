<?php // The names of these actions are not in the calls

namespace Hooks\Order\UnreadNames;

final class Publisher {
	/** @var non-empty-string */
	private string $hook = 'unread_names_property';

	public function publish( string $status, bool $flag ): void {
		$hook = "unread_names_pattern_{$status}";
		do_action( $hook, 1 );
		$outer = "unread_names_outer_{$status}";
		$inner = static function () use ( $status ): void {
			$outer = "unread_names_inner_{$status}";
			do_action( $outer, 1 );
		};
		$inner();
		do_action( $outer, 1 );
		do_action( $this->hook, 1 );
		do_action( $this->name(), 1 );
		do_action( $flag ? 'unread_names_branch' : 'unread_names_other', 1 );
		$constant = Names::SAVED;
		do_action( $constant, 1 ); // error: HookNameCollision "Hook "unread_names_constant" is also a filter"
		$formatted = sprintf( 'unread_names_%1$s_formatted', $status );
		do_action( $formatted, 1 );
		$filter = "unread_names_test_{$status}";
		if ( apply_filters( $filter, true ) === true ) {
			echo 'passed';
		}
		foreach ( [ 'unread_names_loop' ] as $name ) {
			do_action( $name, 1 ); // error: HookNameCollision "Hook "unread_names_loop" is also a filter"
		}
	}

	/** @return non-empty-string */
	private function name(): string {
		return 'unread_names_method';
	}
}

// a function of the project can take the name too
/** @param non-empty-string $hook */
function unread_names_do_action( string $hook ): void {
	wp_schedule_single_event( 1, $hook );
}
unread_names_do_action( 'unread_names_cleanup' );

// this string is no pattern, which would match every name
$template = '{$name}';
do_action( $template );

// the name in a call is no name of another one
add_action( 'unread_names_litreal', function ( int $id ): void {} ); // error: HookNotFound "Hook "unread_names_litreal" not found"

$old = 'unread_names_old';
if ( has_action( $old ) ) {
	_deprecated_hook( $old, '2.0' );
	do_action( $old, 1 );
}

$notice = 'unread_names_notice';
_deprecated_hook( $notice, '2.0' );

_deprecated_hook( 'unread_names_closed', '2.0' );
do_action( 'unread_names_closed', 1 );
