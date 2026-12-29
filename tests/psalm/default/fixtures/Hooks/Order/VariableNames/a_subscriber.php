<?php // Hooks named by a variable of a file analyzed later are known

namespace Hooks\Order\VariableNames;

add_action( 'order_variable_ready', function ( int $id ): void {}, 10, 1 );
add_action( 'order_variable_cron', function (): void {}, 10, 0 );
add_action( 'order_variable_typo', function (): void {}, 10, 0 ); // error: HookNotFound "order_variable_typo"

// a wrong guess changes nothing about a known hook or pattern
add_filter( 'the_content', fn( $content ) => trim( $content ) );
add_filter( 'the_content', fn( $content ) => strlen( $content ) ); // error: InvalidScalarArgument "expects callable[impure](string):string"
add_filter( 'order_variable_pattern_a', fn( $value ) => $value . 'b' );
add_filter( 'order_variable_pattern_a', fn( $value ) => strlen( $value ) ); // error: InvalidScalarArgument "expects callable[impure](string):string"
