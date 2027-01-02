<?php // A similar name is no reason for a report if the known hook cannot be the intended one

// save_post is an action, the_content is a filter
has_filter( 'save_pots' );
has_action( 'the_contents' );

// deprecated in the core and in the project
add_action( 'load_feed_engines', function (): void {} );
// deprecated in the core without a replacement
add_action( 'deleted_blob', '__return_true' );
do_action_deprecated( 'no_suggestion_closed', [], '1.0' );
add_action( 'no_suggestion_clsoed', function (): void {} );
// deprecated by the project in one of two places
/** @deprecated 2.0 */
do_action( 'no_suggestion_purged_cache' );
do_action( 'no_suggestion_purged_cache' );
do_action( ...[ 'no_suggestion_purge_cache' ] );
add_action( 'no_suggestion_purge_cache', function (): void {} );

do_action( 'no_suggestion_order_status' );
function no_suggestion_listen( string $status ): void {
	add_action( "no_suggestion_odrer_{$status}", function (): void {} );
}

add_action( 'no_suggestion_order_sttaus', function (): void {} ); // error: HookNotFound "Did you mean "no_suggestion_order_status"?"
