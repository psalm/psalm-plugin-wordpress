<?php

/**
 * Taint annotations of WordPress functions and methods.
 *
 * A later stub replaces the earlier declaration as a whole, so the types of wordpress-stubs are repeated here.
 * Without @psalm-flow Psalm drops every taint of the value, not only the escaped ones. @psalm-taint-specialize
 * keeps a tainted call from tainting the results of the other calls.
 */

/**
 * @param string|int|float $text
 * @return string
 * @psalm-taint-escape html
 * @psalm-taint-escape has_quotes
 * @psalm-taint-specialize
 * @psalm-flow ($text) -> return
 */
function esc_html($text) {}

/**
 * @param string|int|float $text
 * @return string
 * @psalm-taint-escape html
 * @psalm-taint-escape has_quotes
 * @psalm-taint-specialize
 * @psalm-flow ($text) -> return
 */
function esc_attr($text) {}

/**
 * @param string|int|float $text
 * @return string
 * @psalm-taint-escape html
 * @psalm-taint-escape has_quotes
 * @psalm-taint-specialize
 * @psalm-flow ($text) -> return
 */
function esc_textarea($text) {}

/**
 * @param string|int|float $text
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

/**
 * @param string|array $value
 * @return string|array
 * @phpstan-template T
 * @phpstan-param T $value
 * @phpstan-return (
 *     T is string ? string : (
 *         T is array ? array<key-of<T>, ( value-of<T> is string ? string : value-of<T> )> : T
 *     )
 * )
 * @psalm-taint-specialize
 * @psalm-flow ($value) -> return
 */
function wp_unslash($value) {}

/**
 * @param string|string[] $data
 * @return string|string[]
 * @phpstan-template TKey of array-key
 * @phpstan-param string|array<TKey, string> $data
 * @phpstan-return ( $data is string ? string : array<TKey, string> )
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
     */
    public function get_param($key) {}

    /**
     * @return array<mixed>
     * @phpstan-return T
     * @psalm-taint-source input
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

class wpdb
{
    /**
     * @param string $query
     * @return int|bool
     * @psalm-taint-sink sql $query
     */
    public function query($query) {}

    /**
     * @param string|null $query
     * @param int $x
     * @param int $y
     * @return string|null
     * @phpstan-return non-empty-string|null
     * @psalm-taint-sink sql $query
     */
    public function get_var($query = null, $x = 0, $y = 0) {}

    /**
     * @param string|null $query
     * @param string $output
     * @param int $y
     * @return array|object|null
     * @phpstan-param 'OBJECT'|'ARRAY_A'|'ARRAY_N' $output
     * @phpstan-param int<0, max> $y
     * @phpstan-return (
     *     $query is non-falsy-string
     *         ? (
     *             $output is 'OBJECT'
     *                 ? stdClass|null
     *                 : (
     *                     $output is 'ARRAY_A'
     *                         ? array<array-key, mixed>|null
     *                         : (
     *                             $output is 'ARRAY_N'
     *                                 ? list<mixed>|null
     *                                 : null
     *                         )
     *                 )
     *         )
     *         : null
     * )
     * @psalm-taint-sink sql $query
     */
    public function get_row($query = null, $output = \OBJECT, $y = 0) {}

    /**
     * @param string|null $query
     * @param int $x
     * @return array
     * @phpstan-return list<non-empty-string|null>
     * @psalm-taint-sink sql $query
     */
    public function get_col($query = null, $x = 0) {}

    /**
     * @param string|null $query
     * @param string $output
     * @return array|null
     * @phpstan-param 'OBJECT'|'OBJECT_K'|'ARRAY_A'|'ARRAY_N' $output
     * @phpstan-return (
     *     $query is non-falsy-string
     *         ? (
     *             $output is 'OBJECT'
     *                 ? list<stdClass>|null
     *                 : (
     *                     $output is 'OBJECT_K'
     *                         ? array<array-key, stdClass>
     *                         : (
     *                             $output is 'ARRAY_A'
     *                                 ? list<array<array-key, mixed>>
     *                                 : (
     *                                     $output is 'ARRAY_N'
     *                                         ? list<list<mixed>>
     *                                         : null
     *                                 )
     *                         )
     *                 )
     *         )
     *         : null
     * )
     * @psalm-taint-sink sql $query
     */
    public function get_results($query = null, $output = \OBJECT) {}
}
