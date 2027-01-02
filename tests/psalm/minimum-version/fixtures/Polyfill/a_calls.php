<?php // b_polyfill.php declares wp_date()

namespace MinimumVersion\Polyfill;

wp_date('Y');
wp_timezone_string(); // of the same version
get_block_bindings_source('shop/price'); // error: RequiresNewerWordPress "needs WordPress 6.5"
