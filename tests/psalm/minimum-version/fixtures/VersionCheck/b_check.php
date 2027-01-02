<?php // loads a_calls.php

if (version_compare(PHP_VERSION, '8.3', '>=') && version_compare(get_bloginfo('version'), '5.9.1', '>=')) {
    require_once __DIR__ . '/a_calls.php';
}

if ('5.4-beta1' <= $GLOBALS['wp_version'] || get_bloginfo('version') >= 6.6) {
    require_once __DIR__ . '/a_calls.php';
}
