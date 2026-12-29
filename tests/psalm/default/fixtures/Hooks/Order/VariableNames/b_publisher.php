<?php // The publisher of the hooks of a_subscriber.php

namespace Hooks\Order\VariableNames;

$hook = 'order_variable_ready';
do_action( $hook, 42 );
$hook = 'order_variable_cron';
wp_schedule_single_event( 1, $hook );

function publish( string $name ): string {
	/** @param string $value The value. */
	return apply_filters( "order_variable_pattern_{$name}", 'a' );
}

function assign(): string {
	$tag = 'the_content';
	$other = 'order_variable_pattern_a';
	return $tag . $other;
}

/**
 * @param non-empty-string $tag
 * @param non-empty-string $other
 */
function wrong_guess( string $tag, string $other ): void {
	do_action( $tag );
	do_action( $other );
}
