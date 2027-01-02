<?php // b_hook.php adds these functions to hooks that are as new

namespace MinimumVersion\HookCallback;

function register_abilities(): void
{
    wp_has_ability('shop/price'); // since 6.9
    get_block_bindings_source('shop/price'); // error: RequiresNewerWordPress "needs WordPress 6.5"
}

/**
 * @param \WP_Block_Template[] $templates
 * @return \WP_Block_Template[]
 */
function filter_templates(array $templates): array
{
    return wp_is_block_theme() ? $templates : get_block_templates(); // since 5.9 and 5.8
}
