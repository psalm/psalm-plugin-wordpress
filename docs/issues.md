# Issues

The first five issues come from this plugin. Psalm reports them at every error level, except `PrivateWordPressFunction`.

## HookNotFound

The name looks like a typo of a known hook, or the hook is of the other kind (action or filter). [Other unknown hooks](hooks.md#unknown-hooks) are reported only with `reportAllUnknownHooks`.

```php
// HookNotFound: Hook "save_posts" not found. Did you mean "save_post"?
add_action( 'save_posts', 'wp_cache_flush' );

// HookNotFound: Hook "the_content" is a filter not an action
add_action( 'the_content', 'wpautop' );

// No issue
add_filter( 'the_content', 'wpautop' );
```

To fix it:

* Correct the name or the function.
* If another plugin fires the hook, [add its hooks](hooks.md#add-the-hooks-of-another-plugin).
* If WordPress deprecated the hook, use its replacement, such as `allowed_block_types_all` for `allowed_block_types`.

## HookInvalidArgs

The callback is a built-in PHP function without parameters, and the action passes no arguments. WordPress then passes an empty string to the callback, and PHP stops with an `ArgumentCountError`.

```php
// HookInvalidArgs: Hook "shutdown" does not accept any args, but WordPress passes an
// empty string to the callback and the built-in function "ob_end_flush" throws on it.
// Please pass 0 as 4th argument
add_action( 'shutdown', 'ob_end_flush' );

// No issue
add_action( 'shutdown', 'ob_end_flush', 10, 0 );
```

## DeprecatedHook

The hook is fired with `do_action_deprecated()` or `apply_filters_deprecated()`, or has a `@deprecated` tag. Use its replacement.

```php
do_action_deprecated( 'shop_paid', [ 5 ], '2.0', 'shop_order_paid' );
do_action( 'shop_order_paid', 5 );

// DeprecatedHook: Hook "shop_paid" is deprecated
add_action( 'shop_paid', 'wp_cache_flush' );

// No issue
add_action( 'shop_order_paid', 'wp_cache_flush' );
```

## MissingPermissionCallback

A REST route has no `permission_callback`. WordPress then calls it without checking who asks, and shows a notice only in debug mode.

```php
// MissingPermissionCallback: The REST endpoint has no "permission_callback", so WordPress
// does not check who calls it. Pass a callback that checks the permission, or
// "__return_true" if it is public on purpose
register_rest_route( 'shop/v1', '/orders', [
    'methods'  => 'DELETE',
    'callback' => 'shop_delete_orders',
] );

// No issue
register_rest_route( 'shop/v1', '/orders', [
    'methods'             => 'DELETE',
    'callback'            => 'shop_delete_orders',
    'permission_callback' => fn(): bool => current_user_can( 'manage_options' ),
] );
```

Psalm checks only options that are written as an array in the call.

## PrivateWordPressFunction

WordPress marks the function with `@access private`, so only WordPress itself should call it, and any release can change or remove it. Many of these functions have no public replacement, so this is an error only at error level 1, and an info at every other level.

```php
// PrivateWordPressFunction: The function _get_cron_array() is private to WordPress and may change without notice
$events = _get_cron_array();
```

To get an error at every level, add this to `<issueHandlers>` in `psalm.xml`:

```xml
<PluginIssue name="PrivateWordPressFunction" errorLevel="error" />
```

Functions that your project declares itself, in a file that Psalm scans, are not reported.

## Silence an issue

One call:

```php
/** @psalm-suppress HookNotFound */
add_action( 'acme_shop_paid', 'wp_cache_flush' );
```

A directory or the whole project, in `psalm.xml`. Only the issues of this plugin need `<PluginIssue>`:

```xml
<issueHandlers>
    <PluginIssue name="HookNotFound">
        <errorLevel type="suppress">
            <directory name="integrations" />
        </errorLevel>
    </PluginIssue>
    <InvalidGlobal errorLevel="suppress" />
</issueHandlers>
```

All existing issues: use a [baseline](https://psalm.dev/docs/running_psalm/dealing_with_code_issues/#using-a-baseline-file). If Psalm reports `UnusedBaselineEntry` after you fixed an issue, run `./tools/psalm/vendor/bin/psalm --update-baseline`.

The baseline also hides `Tainted*` issues. To see those you haven't fixed yet, delete their elements, such as `<TaintedHtml>`, from `psalm-baseline.xml`. Psalm then reports them again and exits with code 2, so CI fails until you fix them.

## Common issues of Psalm

| Issue | Meaning and fix |
| --- | --- |
| [`InvalidArgument`](https://psalm.dev/docs/running_psalm/issues/InvalidArgument/), [`InvalidScalarArgument`](https://psalm.dev/docs/running_psalm/issues/InvalidScalarArgument/) at `add_action()` or `add_filter()` | The callback doesn't fit the [hook](hooks.md#what-is-checked). Correct its types, or pass the number of its parameters as 4th argument. |
| [`TaintedHtml`](https://psalm.dev/docs/running_psalm/issues/TaintedHtml/), [`TaintedTextWithQuotes`](https://psalm.dev/docs/running_psalm/issues/TaintedTextWithQuotes/) | User input is printed. [Escape it](taint-analysis.md#what-makes-a-value-safe). |
| [`TaintedSql`](https://psalm.dev/docs/running_psalm/issues/TaintedSql/) | User input is in a query. Pass it as a value to `$wpdb->prepare()`. |
| [`UndefinedFunction`](https://psalm.dev/docs/running_psalm/issues/UndefinedFunction/), [`UndefinedConstant`](https://psalm.dev/docs/running_psalm/issues/UndefinedConstant/) | For your own code, set [`allFunctionsGlobal` and `allConstantsGlobal`](configuration.md#plugins-without-composer-autoloading). See also [constants from `wp-config.php`](configuration.md#constants-from-wp-configphp) and [WooCommerce and ACF](configuration.md#woocommerce-and-advanced-custom-fields). |
| [`UndefinedClass`](https://psalm.dev/docs/running_psalm/issues/UndefinedClass/) | For a class of another plugin, install its [types](configuration.md#woocommerce-and-advanced-custom-fields) or add its code to [`<extraFiles>`](https://psalm.dev/docs/running_psalm/configuration/#extrafiles). |
| [`UndefinedGlobalVariable`](https://psalm.dev/docs/running_psalm/issues/UndefinedGlobalVariable/) in a template | Declare the variable with `/** @var string $title */` at the top of the file, or as a [global](configuration.md#globals). |
| [`InvalidGlobal`](https://psalm.dev/docs/running_psalm/issues/InvalidGlobal/) in a template | `global $post;` is outside of a function. [Suppress it](#silence-an-issue) for the directory with your templates. |
| [`UndefinedPropertyFetch`](https://psalm.dev/docs/running_psalm/issues/UndefinedPropertyFetch/) of `WP_Error` | A function such as `get_term()` can return an error. Check `$term instanceof WP_Term` first. |
| [`UnresolvableInclude`](https://psalm.dev/docs/running_psalm/issues/UnresolvableInclude/) | The path has a variable or the result of a function. A literal path after a constant, such as `MY_PLUGIN_DIR . 'inc/admin.php'`, is not reported. Psalm follows the file only with `__DIR__ . '/inc/admin.php'`. |
| [`MissingOverrideAttribute`](https://psalm.dev/docs/running_psalm/issues/MissingOverrideAttribute/) | Add `#[\Override]` to the method, or set `ensureOverrideAttribute="false"` in `psalm.xml`. |
| [`PossiblyUnusedMethod`](https://psalm.dev/docs/running_psalm/issues/PossiblyUnusedMethod/), [`UnusedClass`](https://psalm.dev/docs/running_psalm/issues/UnusedClass/) | WordPress uses some code by name, such as `column_title()` of a list table. Add `@psalm-api` to the docblock of the class. |
| [`UnusedParam`](https://psalm.dev/docs/running_psalm/issues/UnusedParam/), [`PossiblyUnusedParam`](https://psalm.dev/docs/running_psalm/issues/PossiblyUnusedParam/) | A hook callback needs only a later argument. Start the name of the unused parameter with `_`, such as `$_post_id`. |
