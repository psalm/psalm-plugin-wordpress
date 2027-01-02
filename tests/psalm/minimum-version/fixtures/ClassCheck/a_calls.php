<?php // b_check.php names classes of the same versions

namespace MinimumVersion\ClassCheck;

wp_get_environment_type(); // since 5.5
get_block_templates(); // since 5.8
wp_get_admin_notice('Saved'); // since 6.4
get_block_bindings_source('shop/price'); // error: RequiresNewerWordPress "needs WordPress 6.5"
