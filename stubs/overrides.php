<?php

// The `@property` tags of the WordPress 7 stubs would seal these classes, but their __get() serves
// more properties than the tags name.

/** @psalm-no-seal-properties */
class WP_List_Table {}

/** @psalm-no-seal-properties */
class WP_Object_Cache {}

/**
 * @return array{
 *   path: string,
 *   url: string,
 *   subdir: string,
 *   basedir: string,
 *   baseurl: string,
 *   error: string|false,
 * }
 */
function wp_get_upload_dir() {}

/**
 * WordPress passes three arguments, but a callback may take fewer. Psalm accepts that only for closures, so each number
 * of parameters is a type of its own.
 *
 * @param non-empty-string $tag
 * @param (callable(array<string>, string|null, string): string)
 *     |(callable(array<string>, string|null): string)
 *     |(callable(array<string>): string)
 *     |(callable(): string) $callback
 * @return void
 */
function add_shortcode($tag, $callback) {}

/**
 * @template TFilterValue
 * @param string $hook_name
 * @psalm-param TFilterValue $value
 * @return TFilterValue
 * @psalm-taint-specialize
 */
function apply_filters(string $hook_name, $value, ...$args) {}

/**
 * | Component        |   |
 * | ---------------- | - |
 * | PHP_URL_SCHEME   | 0 |
 * | PHP_URL_HOST     | 1 |
 * | PHP_URL_PORT     | 2 |
 * | PHP_URL_USER     | 3 |
 * | PHP_URL_PASS     | 4 |
 * | PHP_URL_PATH     | 5 |
 * | PHP_URL_QUERY    | 6 |
 * | PHP_URL_FRAGMENT | 7 |
 *
 * @template TComponent of (-1|PHP_URL_*)
 * @param string $url
 * @param TComponent $component
 * @return (
 *     TComponent is -1
 *     ? array{
 *           scheme?: string,
 *           host?: string,
 *           port?: int,
 *           user?: string,
 *           pass?: string,
 *           path?: string,
 *           query?: string,
 *           fragment?: string,
 *       }
 *     : (
 *       TComponent is 2
 *       ? int|null
 *       : string|null
 *     )
 *  )|false
 */
function wp_parse_url(string $url, int $component = -1) {}

/**
 * The stubs allow no null for $setting, but WordPress takes it like an empty string: the errors of all settings.
 *
 * @param string|null $setting
 * @param bool $sanitize
 * @return array<int|string, array{setting: string, code: string, message: string, type: string}>
 */
function get_settings_errors($setting = '', $sanitize = false): array {}

/**
 * The conditional return type of the stubs would report `! is_wp_error( $value )` when the type of $value has no
 * WP_Error, but such a type often comes from an incomplete docblock.
 *
 * @param mixed $thing
 * @psalm-assert-if-true WP_Error $thing
 */
function is_wp_error($thing): bool {}

/**
 * The WordPress 7 stubs allow only string keys, but int keys work too.
 *
 * @param string|array<array-key, mixed>|object $args
 * @param array<array-key, mixed> $defaults
 * @return array<array-key, mixed>
 */
function wp_parse_args($args, $defaults = []) {}

// The WordPress 7 stubs reject arguments that WordPress accepts: the query variable of a custom taxonomy, the `string`
// of plugins_url(), the `int` post ID of a hook, and 'Or'.

/**
 * @param array<array-key, mixed>|string|null $args
 * @return ($args is array{fields: 'ids'|'id=>parent', ...} ? array<int, int> : array<int, WP_Post>)
 */
function get_posts($args = null) {}

function wp_register_script(string $handle, string|false $src, array $deps = [], string|bool|null $ver = false, array|bool $args = []): bool {}

function wp_list_filter(array $input_list, array $args = [], string $operator = 'and'): array {}

function delete_comment_meta(int $comment_id, string $meta_key, mixed $meta_value = ''): bool {}

function delete_post_meta(int $post_id, string $meta_key, mixed $meta_value = ''): bool {}

function delete_term_meta(int $term_id, string $meta_key, mixed $meta_value = ''): bool {}

function delete_user_meta(int $user_id, string $meta_key, mixed $meta_value = ''): bool {}

/**
 * The other keys depend on `error`, but Psalm does not find that out from `! empty( $upload['error'] )`.
 *
 * @param string $name
 * @param null $deprecated
 * @param string $bits
 * @param string|null $time
 * @return array{error: non-falsy-string|false, type: string|false, ...<string, non-empty-string>}
 */
function wp_upload_bits($name, $deprecated, $bits, $time = null) {}
