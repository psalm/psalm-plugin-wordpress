<?php // b_check.php checks for another function of the same version

namespace MinimumVersion\FunctionCheck;

is_php_version_compatible('8.2');
get_block_bindings_source('shop/price'); // error: RequiresNewerWordPress "needs WordPress 6.5"
