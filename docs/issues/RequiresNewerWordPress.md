# RequiresNewerWordPress

WordPress added this function or method after the oldest version that your plugin or theme supports. On an older site, the call stops with a fatal error.

## Example

The main file of this plugin, `shop.php`, says `Requires at least: 6.3`. The comment shows what Psalm prints:

```php
// RequiresNewerWordPress: The function wp_is_serving_rest_request() needs WordPress 6.5, but the
// minimum version in shop.php is 6.3
if ( ! wp_is_serving_rest_request() ) {
    wp_enqueue_style( 'shop' );
}
```

If you don't need the older versions, raise `Requires at least` to `6.5`. Otherwise check first that the function exists, here for one that WordPress added in 6.7:

```php
echo esc_html( function_exists( 'wp_get_wp_version' ) ? wp_get_wp_version() : get_bloginfo( 'version' ) );
```

For a method, compare the version:

```php
if ( version_compare( get_bloginfo( 'version' ), '6.4', '>=' ) ) {
    wp_get_theme()->delete_pattern_cache();
}
```

`method_exists()` silences the issue too, but Psalm reports it as `RedundantCondition` if it knows the class.

## Where the minimum version comes from

Psalm reads `Requires at least` in the directory of `psalm.xml`: from the main plugin file or `style.css`, or from `readme.txt` if that file doesn't have it. The option [`minimumWordPressVersion`](../configuration.md) replaces it. Without a version, or with several plugins in that directory, nothing is checked. The check also needs the default stubs, see `useDefaultStubs`.

## When Psalm reports nothing

The check can be far from the call, such as in the file that loads this one. So Psalm reports no function or method of WordPress 6.5 if your project has one of these signs anywhere:

* the version in quotes, such as `'6.5'` or `'6.5.2'`, or after `<`, `<=`, `>` or `>=`, unless it is compared with `PHP_VERSION` or `phpversion()`
* the name of a function, class or hook of 6.5 in quotes
* a class of 6.5 before `::class` or after `instanceof`
* your own declaration of a function of 6.5

Your project here also includes the PHP files next to `psalm.xml`, even if `projectFiles` doesn't have them. In the file that has the sign, nothing older than 6.5 is reported either.

Psalm skips functions that it finds declared in libraries, and methods whose name is in quotes in the same file, such as `'has_errors'` or `'WP_Error::has_errors'`.

There are [several ways to silence an issue](index.md#silence-an-issue).

## Limits

Psalm doesn't check:

* classes, such as `new WP_HTML_Tag_Processor()`, and the methods of a class that is newer itself
* parameters, hooks, and functions that are passed by name, such as `'wp_is_serving_rest_request'`
* functions and methods without a version in the code of WordPress
* patch versions: a function of 5.0.3 counts as 5.0
* `get_block_wrapper_attributes()`, as older versions don't load the `render.php` of a block

A hook with a variable part, such as `render_block_core/paragraph`, is no sign of its version.
