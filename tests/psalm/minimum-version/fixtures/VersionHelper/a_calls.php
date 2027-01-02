<?php // b_check.php has the version in a constant

namespace MinimumVersion\VersionHelper;

wp_get_script_tag(['src' => 'shop.js']);
get_block_bindings_source('shop/price'); // error: RequiresNewerWordPress "needs WordPress 6.5"
