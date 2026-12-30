<?php // An unknown hook with a name similar to a known one is reported

add_action( 'save_pots', function (): void {} ); // error: HookNotFound "Hook "save_pots" not found. Did you mean "save_post"?"
add_action( 'admin-menu', function (): void {} ); // error: HookNotFound "Did you mean "admin_menu"?"
add_action( 'Init', function (): void {} ); // error: HookNotFound "Did you mean "init"?"
remove_action( 'wp_enqueue_script', 'typos_enqueue' ); // error: HookNotFound "Did you mean "wp_enqueue_scripts"?"
has_filter( 'the_contents' ); // error: HookNotFound "Did you mean "the_content"?"

// a hook of the project
add_action( 'typos_order_piad', function (): void {} ); // error: HookNotFound "Did you mean "typos_order_paid"?"
do_action( 'typos_order_paid' );
