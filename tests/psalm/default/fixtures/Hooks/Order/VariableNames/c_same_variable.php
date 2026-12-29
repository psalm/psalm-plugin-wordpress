<?php // A variable of another function says nothing about the kind of a hook

namespace Hooks\Order\VariableNames;

function value(): mixed {
	$filter = 'order_variable_value';
	return apply_filters( $filter, 1 );
}

function go(): void {
	$hook = 'order_variable_go';
	do_action( $hook, 1 );
}

/**
 * @param non-empty-string $filter
 * @param non-empty-string $hook
 */
function run( string $filter, string $hook ): void {
	do_action( $filter );
	do_action_deprecated( $hook, [], '1.0' );
}

add_filter( 'order_variable_value', fn( int $value ): int => $value );
add_action( 'order_variable_go', function ( int $id ): void {} );

// the filter matches the pattern of an action
function fire( string $name ): void {
	do_action( "order_variable_fire_{$name}", 1 );
}

function title(): mixed {
	$hook = 'order_variable_fire_title';
	return apply_filters( $hook, 'x' );
}

add_filter( 'order_variable_fire_title', fn( string $value ): string => $value );
