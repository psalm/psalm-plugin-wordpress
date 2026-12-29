<?php // Hooks named by global constants of files analyzed later are known

add_action( 'order_constant_global', function (): void {}, 10, 0 );
add_action( 'order_constant_namespaced', function (): void {}, 10, 0 );
add_action( 'order_constant_typo', function (): void {}, 10, 0 ); // error: HookNotFound "order_constant_typo"
