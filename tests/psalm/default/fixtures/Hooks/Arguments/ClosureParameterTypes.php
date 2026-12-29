<?php // Closures keep the types of the hook when some invocation has unknown arguments

namespace Hooks\Arguments\ClosureParameterTypes;

use function Psalm\Testing\assertType;

/** @param list<mixed> $args */
function replay( array $args ): void {
	do_action_ref_array( 'post_updated', $args );
	wp_schedule_single_event( 1, 'closure_types_cron', $args );
}

add_action( 'post_updated', function ( $id, $after, $before, $more ): void {
	assertType( 'int', $id );
	assertType( '\WP_Post', $before );
	assertType( 'mixed', $more );
}, 10, 4 );

add_action( 'closure_types_cron', function ( $a, $b ): void {
	assertType( 'mixed', $b );
}, 10, 2 );

$hook = 'closure_types_analysis';
$result = apply_filters( $hook, 'abc' );
add_filter( 'closure_types_analysis', fn( $value ): mixed => $value );
