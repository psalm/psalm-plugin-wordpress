<?php // the callback of a_callback.php

require_once __DIR__ . '/a_callback.php';

add_action('wp_abilities_api_init', 'MinimumVersion\HookCallback\register_abilities');
