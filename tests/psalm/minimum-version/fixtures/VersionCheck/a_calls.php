<?php // b_check.php compares the version of WordPress

namespace MinimumVersion\VersionCheck;

get_block_theme_folders(); // since 5.9
apply_shortcodes('[price]'); // since 5.4
wp_interactivity_get_context(); // since 6.6
get_block_bindings_source('shop/price'); // error: RequiresNewerWordPress "needs WordPress 6.5"
