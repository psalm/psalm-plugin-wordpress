<?php // the version is in a constant of b_constant.php

namespace MinimumVersion\VersionConstant;

if (version_compare(get_bloginfo('version'), REQUIRED, '>=')) {
    wp_get_script_tag(['src' => 'shop.js']);
    get_block_bindings_source('shop/price'); // error: RequiresNewerWordPress "needs WordPress 6.5"
}
