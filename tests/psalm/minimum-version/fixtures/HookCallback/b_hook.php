<?php // the callbacks of a_callback.php

require_once __DIR__ . '/a_callback.php';

add_action('wp_abilities_api_init', 'MinimumVersion\HookCallback\register_abilities');
add_filter('get_block_templates', 'MinimumVersion\HookCallback\filter_templates'); // since 5.9, the function since 5.8
