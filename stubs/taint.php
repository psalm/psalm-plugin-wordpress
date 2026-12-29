<?php

/**
 * Taint annotations of WordPress functions.
 *
 * A later stub replaces the earlier declaration as a whole, so the types of wordpress-stubs are repeated here.
 * Without @psalm-flow Psalm drops every taint of the value, not only the escaped ones. @psalm-taint-specialize
 * keeps a tainted call from tainting the results of the other calls.
 */

/**
 * @param string $text
 * @return string
 * @psalm-taint-escape html
 * @psalm-taint-escape has_quotes
 * @psalm-taint-specialize
 * @psalm-flow ($text) -> return
 */
function esc_html($text) {}

/**
 * @param string $text
 * @return string
 * @psalm-taint-escape html
 * @psalm-taint-escape has_quotes
 * @psalm-taint-specialize
 * @psalm-flow ($text) -> return
 */
function esc_attr($text) {}

/**
 * @param string $text
 * @return string
 * @psalm-taint-escape html
 * @psalm-taint-escape has_quotes
 * @psalm-taint-specialize
 * @psalm-flow ($text) -> return
 */
function esc_textarea($text) {}

/**
 * @param string $text
 * @return string
 * @psalm-taint-escape html
 * @psalm-taint-escape has_quotes
 * @psalm-taint-specialize
 * @psalm-flow ($text) -> return
 */
function esc_js($text) {}

/**
 * @param string $url
 * @param string[] $protocols
 * @param string $_context
 * @return string
 * @psalm-taint-escape html
 * @psalm-taint-escape has_quotes
 * @psalm-taint-escape html_attribute
 * @psalm-taint-escape url_scheme
 * @psalm-taint-escape header
 * @psalm-taint-specialize
 * @psalm-flow ($url) -> return
 */
function esc_url($url, $protocols = null, $_context = 'display') {}

/**
 * has_quotes is escaped because printing the result is safe. The allowed markup can still break out of an attribute
 * value, so that misuse isn't reported.
 *
 * @param string $content
 * @param array[]|string $allowed_html
 * @param string[] $allowed_protocols
 * @return string
 * @psalm-taint-escape html
 * @psalm-taint-escape has_quotes
 * @psalm-taint-specialize
 * @psalm-flow ($content) -> return
 */
function wp_kses($content, $allowed_html, $allowed_protocols = []) {}

/**
 * @param string $data
 * @return string
 * @psalm-taint-escape html
 * @psalm-taint-escape has_quotes
 * @psalm-taint-specialize
 * @psalm-flow ($data) -> return
 */
function wp_kses_post($data) {}

/**
 * @param string $str
 * @return string
 * @psalm-taint-escape html
 * @psalm-taint-escape header
 * @psalm-taint-specialize
 * @psalm-flow ($str) -> return
 */
function sanitize_text_field($str) {}

/**
 * @param array $pairs
 * @param array $atts
 * @param string $shortcode
 * @return array
 * @psalm-taint-escape extract
 * @psalm-taint-specialize
 * @psalm-flow ($pairs, $atts) -> return
 */
function shortcode_atts($pairs, $atts, $shortcode = '') {}
