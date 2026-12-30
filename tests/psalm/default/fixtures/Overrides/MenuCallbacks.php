<?php // WordPress passes an empty string to the callback of a menu page, which a callback without parameters ignores

function menu_callback(): void {}

/** @psalm-suppress MissingReturnType */
function menu_callback_untyped() {}

/** @param '' $arg */
function menu_callback_empty( string $arg ): void {}

function menu_callback_two( string $arg, string $more ): void {}

add_menu_page( 'Shop', 'Shop', 'manage_options', 'shop', 'menu_callback' );
add_menu_page( 'Shop', 'Shop', 'manage_options', 'shop', 'menu_callback_untyped' );
add_menu_page( 'Shop', 'Shop', 'manage_options', 'shop', 'menu_callback_empty' );
add_menu_page( 'Shop', 'Shop', 'manage_options', 'shop', static function ( string $arg ): void {} );
add_menu_page( 'Shop', 'Shop', 'manage_options', 'shop', 'menu_callback_two' ); // error: InvalidArgument "Argument 5 of add_menu_page"

add_submenu_page( 'shop', 'Orders', 'Orders', 'manage_options', 'orders', 'menu_callback' );
add_submenu_page( 'shop', 'Orders', 'Orders', 'manage_options', 'orders', 'menu_callback_untyped' );
add_submenu_page( 'shop', 'Orders', 'Orders', 'manage_options', 'orders', 'menu_callback_empty' );
add_submenu_page( 'shop', 'Orders', 'Orders', 'manage_options', 'orders', static function ( string $arg ): void {} );
add_submenu_page( 'shop', 'Orders', 'Orders', 'manage_options', 'orders', 'menu_callback_two' ); // error: InvalidArgument "Argument 6 of add_submenu_page"
