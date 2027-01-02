<?php // a newer method that overrides an older one is not reported

namespace MinimumVersion\OverridingMethod;

function add_strategy(\WP_Scripts $scripts): void
{
    $scripts->add_data('shop', 'strategy', 'defer'); // since 6.3, but WP_Dependencies::add_data() since 2.6
    $scripts->get_inline_script_data('shop'); // error: RequiresNewerWordPress "The method WP_Scripts::get_inline_script_data() needs WordPress 6.3"
}
