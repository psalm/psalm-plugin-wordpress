<?php // The position of a menu page can be a numeric string, which avoids the position of another plugin

namespace Overrides\MenuPosition;

add_menu_page( 'Shop', 'Shop', 'manage_options', 'shop', '', '', '55.5' );
add_menu_page( 'Shop', 'Shop', 'manage_options', 'shop', '', '', 'top' ); // error: InvalidArgument "Argument 7 of add_menu_page"

add_submenu_page( 'shop', 'Orders', 'Orders', 'manage_options', 'orders', '', '2' );
add_submenu_page( 'shop', 'Orders', 'Orders', 'manage_options', 'orders', '', 'top' ); // error: InvalidArgument "Argument 7 of add_submenu_page"
