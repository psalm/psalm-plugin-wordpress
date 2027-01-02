<?php // The calls of a hook that the project tags are not reported, those that only WordPress deprecated are

namespace Hooks\DeprecatedInvocations\WithoutNotice;

/** @deprecated 2.0 */
do_action( 'invocations_silent_saved', 1 );
do_action_ref_array( 'invocations_silent_saved', [ 2 ] );

function title( string $title ): string {
	/**
	 * @deprecated 2.0
	 *
	 * @param string $title The title.
	 */
	return apply_filters( 'invocations_silent_title', $title );
}

// the hook file of WordPress has the tag
do_action( 'load_feed_engine' ); // error: DeprecatedHook "Hook "load_feed_engine" is deprecated"
