<?php // loads a_calls.php

if (version_compare(PHP_VERSION, '8.3', '>=') && '5.4.1' <= $GLOBALS['wp_version']) {
    require_once __DIR__ . '/a_calls.php';
}

if (get_bloginfo('version') >= 6.6) {
    require_once __DIR__ . '/a_calls.php';
}
