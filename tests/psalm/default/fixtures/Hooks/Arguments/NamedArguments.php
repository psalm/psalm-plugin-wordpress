<?php // Named arguments are found in any order

// named arguments (global: string callbacks)
function named_arguments_boot(): void {}

add_action( callback: 'named_arguments_boot', hook_name: 'init', accepted_args: 0 );
add_filter( accepted_args: 1, hook_name: 'the_content', callback: fn( string $content ): string => $content );
add_filter( callback: fn( string $content ): int => strlen( $content ), hook_name: 'the_content' ); // error: InvalidScalarArgument "Closure[pure](string):int<0, max> provided"
add_action( callback: 'named_arguments_boot', hook_name: 'named_arguments_typo' ); // error: HookNotFound "named_arguments_typo"

/** @psalm-suppress MixedAssignment */
$count = apply_filters( hook_name: 'named_arguments_count', value: 42 );

wp_schedule_single_event( hook: 'named_arguments_cron', args: [ 1, 2 ], timestamp: 1 );
add_action( 'named_arguments_cron', function ( int $a, int $b ): void {}, 10, 2 );
