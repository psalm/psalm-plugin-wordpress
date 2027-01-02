<?php // A tag tells the users of a deprecated hook nothing, so each invocation is reported

namespace Hooks\DeprecatedInvocations\WithoutNotice;

/** @deprecated 2.0 */
do_action( 'invocations_silent_saved', 1 ); // error: DeprecatedHook "please use "do_action_deprecated" here"
do_action_ref_array( 'invocations_silent_saved', [ 2 ] ); // error: DeprecatedHook "Hook "invocations_silent_saved" is deprecated"

function title( string $title ): string {
	/**
	 * @deprecated 2.0
	 *
	 * @param string $title The title.
	 */
	return apply_filters( 'invocations_silent_title', $title ); // error: DeprecatedHook "please use "apply_filters_deprecated" here"
}

// the hook file of WordPress has the tag
do_action( 'load_feed_engine' ); // error: DeprecatedHook "Hook "load_feed_engine" is deprecated"
