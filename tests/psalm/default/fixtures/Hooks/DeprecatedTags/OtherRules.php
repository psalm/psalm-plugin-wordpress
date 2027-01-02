<?php // A tag counts per kind and for every spelling of a dynamic name, and takes nothing back from WordPress or a notice

namespace Hooks\DeprecatedTags\OtherRules;

// only the action is deprecated
/** @deprecated 2.0 */
do_action( 'other_rules_both' ); // error: HookNameCollision "is also a filter"
apply_filters( 'other_rules_both', 1 ); // error: HookNameCollision "is also an action"
add_filter( 'other_rules_both', '__return_zero' );
add_action( 'other_rules_both', function (): void {} ); // error: DeprecatedHook "Hook "other_rules_both" is deprecated"

// the action is the second hook of its name here
apply_filters( 'other_rules_reversed', 1 ); // error: HookNameCollision "is also an action"
/** @deprecated 2.0 */
do_action( 'other_rules_reversed' ); // error: HookNameCollision "is also a filter"
add_filter( 'other_rules_reversed', '__return_zero' );
add_action( 'other_rules_reversed', function (): void {} ); // error: DeprecatedHook "Hook "other_rules_reversed" is deprecated"

// the second hook of its name too, with the tag on one of two calls
apply_filters( 'other_rules_second_partly', 1 ); // error: HookNameCollision "is also an action"
/** @deprecated 2.0 */
do_action( 'other_rules_second_partly' ); // error: HookNameCollision "is also a filter"
do_action( 'other_rules_second_partly' ); // error: HookNameCollision "is also a filter"
add_action( 'other_rules_second_partly', function (): void {} );

// the name of the variable does not matter
function change( string $status, string $event ): void {
	/** @deprecated 2.0 */
	do_action( "other_rules_tag_first_{$status}" );
	do_action( "other_rules_tag_first_{$event}" );

	do_action( "other_rules_tag_last_{$status}" );
	/** @deprecated 2.0 */
	do_action( "other_rules_tag_last_{$event}" );

	/** @deprecated 2.0 */
	do_action( "other_rules_always_{$status}" );
}

add_action( 'other_rules_tag_first_paid', function (): void {} );
add_action( 'other_rules_tag_last_paid', function (): void {} );
add_action( 'other_rules_always_paid', function (): void {} ); // error: DeprecatedHook "Hook "other_rules_always_paid" is deprecated"

// WordPress has "save_post" without a tag
function save( \WP_Post $post ): void {
	/** @deprecated 2.0 */
	do_action( 'save_post', $post->ID, $post, true );
}

add_action( 'save_post', function (): void {} );

// WordPress deprecated this one
function edit( \WP_Term $term ): void {
	/** @deprecated 2.0 */
	do_action( 'edit_tag_form', $term );
}

add_action( 'edit_tag_form', function (): void {} ); // error: DeprecatedHook "Hook "edit_tag_form" is deprecated, use"

// a notice counts, whatever the other calls say
/** @deprecated 2.0 */
do_action( 'other_rules_noticed' );
do_action( 'other_rules_noticed' );
_deprecated_hook( 'other_rules_noticed', '2.0' );
add_action( 'other_rules_noticed', function (): void {} ); // error: DeprecatedHook "Hook "other_rules_noticed" is deprecated"

// a notice function counts like a tag, whichever comes first
function rename( string $status, string $event ): void {
	do_action_deprecated( "other_rules_renamed_{$event}", [ 1 ], '2.0' );
	/** @deprecated 2.0 */
	do_action( "other_rules_renamed_{$status}", 1 );
}

add_action( 'other_rules_renamed_paid', function ( int $id ): void {} ); // error: DeprecatedHook "Hook "other_rules_renamed_paid" is deprecated"

function listen( string $state ): void {
	add_action( "other_rules_renamed_{$state}", function ( int $id ): void {} ); // error: DeprecatedHook "Hook "other_rules_renamed_{$state}" is deprecated"
}

// a plain fallback next to the notice function changes nothing, whichever spelling comes first
function fall_back( string $status, string $event ): void {
	/** @deprecated 2.0 */
	do_action( "other_rules_tag_then_notice_{$status}", 1 );
	do_action_deprecated( "other_rules_tag_then_notice_{$event}", [ 1 ], '2.0' );
	do_action( "other_rules_tag_then_notice_{$event}", 1 );

	do_action_deprecated( "other_rules_notice_then_tag_{$event}", [ 1 ], '2.0' );
	do_action( "other_rules_notice_then_tag_{$event}", 1 );
	/** @deprecated 2.0 */
	do_action( "other_rules_notice_then_tag_{$status}", 1 );
}

add_action( 'other_rules_tag_then_notice_paid', function ( int $id ): void {} ); // error: DeprecatedHook "Hook "other_rules_tag_then_notice_paid" is deprecated"
add_action( 'other_rules_notice_then_tag_paid', function ( int $id ): void {} ); // error: DeprecatedHook "Hook "other_rules_notice_then_tag_paid" is deprecated"

function watch( string $state ): void {
	add_action( "other_rules_tag_then_notice_{$state}", function ( int $id ): void {} ); // error: DeprecatedHook "Hook "other_rules_tag_then_notice_{$state}" is deprecated"
	add_action( "other_rules_notice_then_tag_{$state}", function ( int $id ): void {} ); // error: DeprecatedHook "Hook "other_rules_notice_then_tag_{$state}" is deprecated"
}
