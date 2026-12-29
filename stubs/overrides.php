<?php

// phpcs:disable HM.Functions.NamespacedFunctions.MissingNamespace,PEAR.NamingConventions.ValidClassName.StartWithCapital,PSR1.Classes.ClassDeclaration.MissingNamespace,Squiz.Commenting.FunctionComment.InvalidNoReturn,Squiz.Commenting.FunctionComment.MissingParamName

class WP_CLI
{
    /**
     * @param string $name
     * @param callable|class-string|object $callable
     * @param array{
     *     before_invoke?: callable,
     *     after_invoke?: callable,
     *     shortdesc?: string,
     *     longdesc?: string,
     *     synopsis?: string|array<array-key, mixed>,
     *     when?: string,
     *     is_deferred?: bool
     * } $args
     * @return bool
     */
    // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames -- WP-CLI's parameter name, for named arguments.
    public static function add_command(string $name, $callable, array $args = []) {}

    /**
     * @template TExit of bool|int
     * @param string|WP_Error|Exception|Throwable $message
     * @psalm-param TExit $exit
     * @return (
     *     TExit is true
     *     ? no-return
     *     : null
     * )
     */
    // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames -- WP-CLI's parameter name, for named arguments.
    public static function error($message, $exit = true) {}
}

/**
 * The WordPress 7 stubs' `@property` tags would seal the class, and plugins add their own table properties to $wpdb.
 *
 * @psalm-no-seal-properties
 */
class wpdb
{
    /**
     * @param string $query
     * @param array<scalar|null>|scalar|null ...$args
     * @return string|null
     * @psalm-ignore-nullable-return
     * @psalm-taint-specialize
     * @psalm-flow ($query) -> return
     */
    public function prepare($query, ...$args) {}

    /**
     * Null only when the query is empty, the output mode is unknown, or the database is not connected.
     *
     * @param string|null $query
     * @param 'OBJECT'|'OBJECT_K'|'ARRAY_A'|'ARRAY_N' $output
     * @return (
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
     * @psalm-ignore-nullable-return
     */
    public function get_results($query = null, $output = OBJECT) {}

    /**
     * @param string $text
     * @return string
     * @psalm-taint-specialize
     * @psalm-flow ($text) -> return
     */
    public function esc_like($text) {}
}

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
 * @return array[] {
 *     Array of settings error arrays.
 *
 *     @type array ...$0 {
 *         Associative array of setting error data.
 *
 *         @type string $setting Slug title of the setting to which this error applies.
 *         @type string $code    Slug-name to identify the error. Used as part of 'id' attribute in HTML output.
 *         @type string $message The formatted message text to display to the user (will be shown inside styled
 *                               `<div>` and `<p>` tags).
 *         @type string $type    Optional. Message type, controls HTML class. Possible values include 'error',
 *                               'success', 'warning', 'info'. Default 'error'.
 *     }
 * }
 * @psalm-return array<int|string, array{
 *   setting: string,
 *   code: string,
 *   message: string,
 *   type: string,
 * }>
 */
function get_settings_errors($setting = '', $sanitize = false): array {}

/**
 * @param WP_Error|mixed $error
 * @psalm-assert-if-true WP_Error $error
 */
function is_wp_error($error): bool {}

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
