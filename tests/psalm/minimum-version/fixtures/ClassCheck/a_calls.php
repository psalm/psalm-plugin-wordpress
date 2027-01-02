<?php // b_check.php names a class of the same version

namespace MinimumVersion\ClassCheck;

wp_get_environment_type();
get_block_bindings_source('shop/price'); // error: RequiresNewerWordPress "needs WordPress 6.5"
