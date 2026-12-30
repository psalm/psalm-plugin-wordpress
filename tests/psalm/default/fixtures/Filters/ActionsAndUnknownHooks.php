<?php // add_action() and add_filter() only call their filter function: both work with a hook of either kind

namespace Filters\ActionsAndUnknownHooks;

// add_filter to an unknown hook takes the arguments of add_filter
/** @psalm-suppress HookNotFound */
add_filter( 'actions_and_unknown_nowhere', function () {
	return 1;
}, 10, 2 );

// the callback of an action is checked as one of an action
do_action( 'actions_and_unknown_action' );

add_filter( 'actions_and_unknown_action', function () {
	echo 'some stuff';
} );
remove_filter( 'actions_and_unknown_action', 'actions_and_unknown_callback' );
has_filter( 'actions_and_unknown_action' );
doing_filter( 'actions_and_unknown_action' );
remove_all_filters( 'actions_and_unknown_action' );
did_filter( 'actions_and_unknown_action' ); // error: HookNotFound "Hook "actions_and_unknown_action" is an action not a filter"

// the callback of a filter is checked as one of a filter
/** @param string $title The title. */
$title = apply_filters( 'actions_and_unknown_title', 'a' );

add_action( 'actions_and_unknown_title', fn( string $title ): string => trim( $title ) );
add_action( 'actions_and_unknown_title', function ( string $title ): void {} ); // error: InvalidArgument "Argument 2 of add_action expects callable[impure](string):string, but Closure[pure](string):void provided"
remove_action( 'actions_and_unknown_title', 'actions_and_unknown_callback' );
has_action( 'actions_and_unknown_title' );
doing_action( 'actions_and_unknown_title' );
remove_all_actions( 'actions_and_unknown_title' );
did_action( 'actions_and_unknown_title' ); // error: HookNotFound "Hook "actions_and_unknown_title" is a filter not an action"

// only the deprecation is known, not the kind
_deprecated_hook( 'actions_and_unknown_marked', '1.0' );
add_filter( 'actions_and_unknown_marked', fn( int $a, int $b ): int => $a, 10, 2 ); // error: DeprecatedHook "Hook "actions_and_unknown_marked" is deprecated"
add_action( 'actions_and_unknown_marked', function (): void {} ); // error: DeprecatedHook "Hook "actions_and_unknown_marked" is deprecated"

// a dynamic name of the other kind exists, but does not say which callbacks fit
function run( string $name ): void {
	do_action( "actions_and_unknown_event_{$name}", 1 );
	add_filter( "actions_and_unknown_event_{$name}_done", fn( int $a, int $b ): int => $a, 10, 2 );
}

// the core has the filter "{$type}_template": a dynamic name of an action can be another hook, also with its spelling
function template_actions( string $type, string $kind ): void {
	add_action( "{$type}_template", function (): void {} );
	add_action( "{$kind}_template", function (): void {} );
}

add_filter( 'actions_and_unknown_event_saved', fn( int $a, int $b ): int => $a, 10, 2 );
did_filter( 'actions_and_unknown_event_saved' ); // error: HookNotFound "Hook "actions_and_unknown_event_saved" not found"
add_filter( 'actions_and_unknown_other_event', '__return_true' ); // error: HookNotFound "Hook "actions_and_unknown_other_event" not found"
