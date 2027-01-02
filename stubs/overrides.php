<?php

// The `@property` tags of the WordPress 7 stubs would seal these classes, but their __get() serves
// more properties than the tags name.

/** @psalm-no-seal-properties */
class WP_List_Table {}

/** @psalm-no-seal-properties */
class WP_Object_Cache {}

/** @psalm-no-seal-properties */
final class WP_Post
{
    // WordPress allows dynamic properties instead, but Psalm reports the assignment of one
    public function __set($key, $value) {}
}

/** @psalm-no-seal-properties */
class WP_User {}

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
 * of parameters is a type of its own. WordPress documents a null $content, but always passes a string, so a callback may
 * require one. The `string|null` types give an untyped closure the documented type.
 *
 * @param non-empty-string $tag
 * @param (callable(array<string>, string|null, string): (scalar|null))
 *     |(callable(array<string>, string|null): (scalar|null))
 *     |(callable(array<string>, string, string): (scalar|null))
 *     |(callable(array<string>, string): (scalar|null))
 *     |(callable(array<string>): (scalar|null))
 *     |(callable(): (scalar|null)) $callback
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

/** @param array|''|false|null $deps */
function wp_register_script(string $handle, string|false $src, $deps = [], string|int|bool|null $ver = false, array|bool $args = []): bool {}

function wp_list_filter(array $input_list, array $args = [], string $operator = 'and'): array {}

function delete_comment_meta(int $comment_id, string $meta_key, mixed $meta_value = ''): bool {}

/** @param int|numeric-string $post_id */
function delete_post_meta($post_id, string $meta_key, mixed $meta_value = ''): bool {}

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

// The stubs reject arguments that WordPress accepts: a file time as the version, '', false or null for no dependencies,
// 'yes' and 'no' for $autoload, and slugs that Psalm does not know to be non-empty.
//
// WordPress ignores what the callbacks of the menu and activation functions return, and passes them one argument: an
// empty string or a bool. With `: mixed` Psalm would report a callback without a declared return type.

/**
 * With both tags for $args, as in the stubs, Psalm reports 'all' as InvalidScalarArgument, not as InvalidArgument.
 *
 * @param string $handle
 * @param string $src
 * @param string[]|''|false|null $deps
 * @param string|int|bool|null $ver
 * @param array|bool $args
 * @phpstan-param array{
 *     in_footer?: bool,
 *     strategy?: 'async'|'defer',
 *     fetchpriority?: 'low'|'auto'|'high',
 *     module_dependencies?: array<non-empty-string|array{id: non-empty-string, ...}>,
 * }|bool $args
 */
function wp_enqueue_script($handle, $src = '', $deps = [], $ver = false, $args = []) {}

/**
 * @param string $handle
 * @param string|false $src
 * @param string[]|''|false|null $deps
 * @param string|int|bool|null $ver
 * @param string $media
 * @return bool
 */
function wp_register_style($handle, $src, $deps = [], $ver = false, $media = 'all') {}

/**
 * @param string $handle
 * @param string $src
 * @param string[]|''|false|null $deps
 * @param string|int|bool|null $ver
 * @param string $media
 */
function wp_enqueue_style($handle, $src = '', $deps = [], $ver = false, $media = 'all') {}

/**
 * @param string $option
 * @param mixed $value
 * @param bool|'yes'|'no'|null $autoload
 * @return bool
 */
function update_option($option, $value, $autoload = null) {}

/**
 * @param string $option
 * @param mixed $value
 * @param ''|null $deprecated
 * @param bool|'yes'|'no'|null $autoload
 * @return bool
 */
function add_option($option, $value = '', $deprecated = '', $autoload = null) {}

/**
 * The template is invariant, so a request without a type is no WP_REST_Request<array>.
 *
 * @template T of array
 * @param WP_REST_Request<T>|string $request
 * @return WP_REST_Response
 */
function rest_do_request($request) {}

/**
 * @param string $type
 * @param bool|int $gmt
 * @return ($type is 'timestamp'|'U' ? int : string)
 */
function current_time($type, $gmt = false) {}

/**
 * @param string $form_post
 * @param string $type
 * @param bool|WP_Error $error
 * @param string|false $context
 * @param array|null $extra_fields
 * @param bool $allow_relaxed_file_ownership
 * @return bool|array
 */
function request_filesystem_credentials($form_post, $type = '', $error = false, $context = '', $extra_fields = null, $allow_relaxed_file_ownership = false) {}

/**
 * @param string $file
 * @param callable(bool)|callable() $callback
 * @return void
 */
function register_activation_hook($file, $callback) {}

/**
 * @param string $file
 * @param callable(bool)|callable() $callback
 * @return void
 */
function register_deactivation_hook($file, $callback) {}

/**
 * @param string $page_title
 * @param string $menu_title
 * @param string $capability
 * @param string $menu_slug
 * @param ''|callable('')|callable()|null $callback
 * @param string $icon_url
 * @param int|float|numeric-string|null $position
 * @return string
 */
function add_menu_page($page_title, $menu_title, $capability, $menu_slug, $callback = '', $icon_url = '', $position = null) {}

/**
 * @param string $parent_slug
 * @param string $page_title
 * @param string $menu_title
 * @param string $capability
 * @param string $menu_slug
 * @param ''|callable('')|callable()|null $callback
 * @param int|float|numeric-string|null $position
 * @return string|false
 */
function add_submenu_page($parent_slug, $page_title, $menu_title, $capability, $menu_slug, $callback = '', $position = null) {}

/**
 * @param string $route_namespace
 * @param string $route
 * @param array $args
 * @param bool $override
 * @return bool
 */
function register_rest_route($route_namespace, $route, $args = [], $override = false) {}

/**
 * False is as rare as for json_encode(), where Psalm ignores it too.
 *
 * @param mixed $value
 * @param int $flags
 * @param int<1, max> $depth
 * @return non-empty-string|false
 * @psalm-ignore-falsable-return
 */
function wp_json_encode($value, $flags = 0, $depth = 512) {}

/**
 * The class depends on the page, which a template knows from its name or is_tax(). With the classes of the stubs Psalm
 * reports the properties of a term, because WP_Post_Type does not have them.
 *
 * @return object|null
 */
function get_queried_object() {}

/**
 * The database returns IDs as strings. The return type depends on $post, so ParameterTypeHandler can't add the type, and a
 * row of the posts table is not accepted: Psalm would expect false for the object of a page.
 *
 * @param int|numeric-string|WP_Post $post
 * @param bool $leavename
 * @return ($post is WP_Post ? string : string|false)
 */
function get_permalink($post = 0, $leavename = false) {}

/**
 * The function only writes $result, which may be undefined before.
 *
 * @param string $input_string
 * @param mixed $result
 * @param-out array<int|string, array|string> $result
 */
function wp_parse_str($input_string, &$result) {}
