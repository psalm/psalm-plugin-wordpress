<?php // add_filter() on an unknown hook or on an action keeps its own parameters, and an action is not a filter

namespace Filters\ActionsAndUnknownHooks;

// add_filter to an unknown hook takes the arguments of add_filter
/** @psalm-suppress HookNotFound */
add_filter( 'actions_and_unknown_nowhere', function () {
	return 1;
}, 10, 2 );

// add_filter to an action takes the arguments of add_filter
do_action( 'actions_and_unknown_action' );

/** @psalm-suppress HookNotFound */
add_filter( 'actions_and_unknown_action', function () {
	return 1;
} );

// add_filter instead of add_action
do_action( 'actions_and_unknown_echo' );

add_filter( 'actions_and_unknown_echo', function () { // error: HookNotFound "is an action not a filter"
	echo 'some stuff';
} );
