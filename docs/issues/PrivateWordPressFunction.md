# PrivateWordPressFunction

WordPress marks this function with `@access private`: only WordPress itself should call it. It works today, but any new version can change or remove it without notice. If it is removed, your code stops with a fatal error.

## Example

The comment shows what Psalm prints:

```php
// PrivateWordPressFunction: The function _get_cron_array() is private to WordPress and may
// change without notice
if ( array_column( _get_cron_array(), 'shop_sync' ) === [] ) {
    wp_schedule_event( time(), 'daily', 'shop_sync' );
}
```

Use a public function if there is one:

```php
if ( wp_next_scheduled( 'shop_sync' ) === false ) {
    wp_schedule_event( time(), 'daily', 'shop_sync' );
}
```

## When it is not a mistake

Many private functions have no public replacement. For example, only `_get_cron_array()` returns the events of all hooks. Silence the issue for that call, and test it with each new version of WordPress:

```php
function shop_get_all_events(): array {
    /** @psalm-suppress PrivateWordPressFunction */
    return _get_cron_array();
}
```

There are [more ways to silence an issue](index.md#silence-an-issue), for example for a whole directory.

## Error or info

This is an error only at [error level](https://psalm.dev/docs/running_psalm/error_levels/) 1, the strictest one. At all others it is an info, which Psalm shows only with `--show-info=true`. To make it an error at every level, add this inside the `<psalm>` element of `psalm.xml`:

```xml
<issueHandlers>
    <PluginIssue name="PrivateWordPressFunction" errorLevel="error" />
</issueHandlers>
```

If your project defines a function with the same name, in a file that Psalm scans, calls of it are not reported.
