<?php // did_action() and did_filter() count one kind only: they return 0 for a hook that is only of the other kind

namespace Hooks\Names\Counters;

do_action( 'counters_saved', 1 );
did_action( 'counters_saved' );
did_filter( 'counters_saved' ); // error: HookNotFound "Hook "counters_saved" is an action not a filter"

apply_filters( 'counters_title', 'a' );
did_filter( 'counters_title' );
did_action( 'counters_title' ); // error: HookNotFound "Hook "counters_title" is a filter not an action"

do_action( 'counters_action_first', 1 ); // error: HookNameCollision "Hook "counters_action_first" is also a filter"
apply_filters( 'counters_action_first', 'a' ); // error: HookNameCollision "Hook "counters_action_first" is also an action"
did_action( 'counters_action_first' );
did_filter( 'counters_action_first' );

apply_filters( 'counters_filter_first', 'a' ); // error: HookNameCollision "Hook "counters_filter_first" is also an action"
do_action( 'counters_filter_first', 1 ); // error: HookNameCollision "Hook "counters_filter_first" is also a filter"
did_action( 'counters_filter_first' );
did_filter( 'counters_filter_first' );

// the action has a dynamic name
function fire( string $event ): void {
	do_action( "counters_{$event}_fired", 1 );
}

apply_filters( 'counters_order_fired', 'a' );
did_action( 'counters_order_fired' );

// both have the same dynamic name
function publish( string $event ): void {
	do_action( "counters_{$event}_published", 1 ); // error: HookNameCollision "Hook "counters_{$event}_published" is also a filter"
	apply_filters( "counters_{$event}_published", 'a' ); // error: HookNameCollision "Hook "counters_{$event}_published" is also an action"
}

apply_filters( 'counters_order_published', 'a' );
did_action( 'counters_order_published' );
did_filter( 'counters_order_published' );

// the action has its name in a variable
$hook = 'counters_variable';
do_action( $hook, 1 ); // error: HookNameCollision "Hook "counters_variable" is also a filter"
apply_filters( 'counters_variable', 'a' );
did_action( 'counters_variable' );
