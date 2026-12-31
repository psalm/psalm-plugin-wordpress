<?php

/**
 * Taint annotations of WordPress functions and methods.
 *
 * A later stub replaces the earlier declaration as a whole, so the types of wordpress-stubs are repeated here.
 * Without @psalm-flow Psalm drops every taint of the value, not only the escaped ones. @psalm-taint-specialize
 * keeps a tainted call from tainting the results of the other calls.
 */

/**
 * @param scalar|null $text
 * @return string
 * @psalm-taint-escape html
 * @psalm-taint-escape has_quotes
 * @psalm-taint-specialize
 * @psalm-flow ($text) -> return
 */
function esc_html($text) {}

/**
 * @param scalar|null $text
 * @return string
 * @psalm-taint-escape html
 * @psalm-taint-escape has_quotes
 * @psalm-taint-specialize
 * @psalm-flow ($text) -> return
 */
function esc_attr($text) {}

/**
 * @param scalar|null $text
 * @return string
 * @psalm-taint-escape html
 * @psalm-taint-escape has_quotes
 * @psalm-taint-specialize
 * @psalm-flow ($text) -> return
 */
function esc_textarea($text) {}

/**
 * @param scalar|null $text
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
 * @param array<array-key, array|true>|string $allowed_html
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
 * @param scalar|array|null $str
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

/**
 * @template T
 * @param T $value
 * @return (T is string ? string : T)
 * @psalm-taint-specialize
 * @psalm-flow ($value) -> return
 */
function wp_unslash($value) {}

/**
 * @param scalar|array<scalar> $data
 * @return string|array<string>
 * @phpstan-template TKey of array-key
 * @phpstan-param scalar|array<TKey, scalar> $data
 * @phpstan-return ( $data is scalar ? string : array<TKey, string> )
 * @psalm-taint-escape sql
 * @psalm-taint-specialize
 * @psalm-flow ($data) -> return
 */
function esc_sql($data) {}

class WP_REST_Request
{
    /**
     * @param string $key
     * @return string|null
     * @psalm-taint-source input
     */
    public function get_header($key) {}

    /**
     * @param string $key
     * @return mixed|null
     * @phpstan-template TOffset of key-of<T>
     * @phpstan-param TOffset $key
     * @phpstan-return T[TOffset]|null
     * @psalm-taint-source input
     * @psalm-taint-escape (T[TOffset] is int ? 'input_except_sleep' : null)
     */
    public function get_param($key) {}

    /**
     * @return array<mixed>
     * @phpstan-return T
     * @psalm-taint-source input
     * @psalm-taint-escape (T is array<array-key, int> ? 'input_except_sleep' : null)
     */
    public function get_params() {}

    /**
     * @return array<string, mixed>
     * @psalm-taint-source input
     */
    public function get_url_params() {}

    /**
     * @return array<mixed>
     * @psalm-taint-source input
     */
    public function get_query_params() {}

    /**
     * @return array<mixed>
     * @psalm-taint-source input
     */
    public function get_body_params() {}

    /**
     * @return array<mixed>|string|int|float|bool|null
     * @psalm-taint-source input
     */
    public function get_json_params() {}
}
