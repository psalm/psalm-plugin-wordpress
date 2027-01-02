<?php // a call of a function that is newer than the minimum version is reported

namespace MinimumVersion\Functions;

get_block_bindings_source('shop/price'); // error: RequiresNewerWordPress "The function get_block_bindings_source() needs WordPress 6.5, but the minimum version in "
\wp_unique_id_from_values(['price' => 1]); // error: RequiresNewerWordPress "The function wp_unique_id_from_values() needs WordPress 6.8"
get_block_bindings_source(...); // error: RequiresNewerWordPress "The function get_block_bindings_source() needs WordPress 6.5"

/** @psalm-suppress RequiresNewerWordPress */
get_block_bindings_source('shop/price');

wp_json_encode(['price' => 1]); // since 4.1
wp_unique_id('price'); // since 5.0.3: patch versions do not count

/*
 * function get_block_bindings_source() in a comment is no sign that the project knows the version, and neither is a
 * comparison with the version of PHP, or a number that is not compared
 */
if (version_compare(PHP_VERSION, '6.5', '>=') || phpversion() >= 6.5) {
    echo json_encode(['opacity' => 6.5]);
    get_block_bindings_source('shop/price'); // error: RequiresNewerWordPress
}
