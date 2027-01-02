<?php // b_hook.php calls this function on a hook that is as new

namespace MinimumVersion\HookCallback;

function register_abilities(): void
{
    wp_has_ability('shop/price');
    get_block_bindings_source('shop/price'); // error: RequiresNewerWordPress "needs WordPress 6.5"
}
