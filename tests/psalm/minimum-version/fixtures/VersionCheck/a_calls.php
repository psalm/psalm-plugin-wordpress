<?php // b_check.php compares the version of WordPress

namespace MinimumVersion\VersionCheck;

get_block_theme_folders();
get_block_bindings_source('shop/price'); // error: RequiresNewerWordPress "needs WordPress 6.5"
