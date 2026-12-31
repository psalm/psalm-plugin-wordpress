# HookNameCollision

An action and a filter have the same name. WordPress keeps one list of callbacks for each name, so it runs the callbacks of the action for the filter too, and the other way around. A callback of an action returns nothing, so the filter gets `null` instead of its value.

## Example

The comments show what Psalm prints:

```php
// HookNameCollision: Hook "shop_panels" is also an action, and WordPress runs the callbacks of
// both. Use another name
wp_cache_set( 'shop_panels', apply_filters( 'shop_panels', [ 'setup', 'fields' ] ) );

// HookNameCollision: Hook "shop_panels" is also a filter, and WordPress runs the callbacks of
// both. Use another name
do_action( 'shop_panels', 'form' );
```

`add_action( 'shop_panels', 'shop_log' )` now puts `null` in the cache, unless `shop_log()` returns the panels.

Psalm doesn't check the arguments and callbacks of such a hook, as it can't tell the two apart.

Give each hook its own name:

```php
wp_cache_set( 'shop_panels', apply_filters( 'shop_panel_names', [ 'setup', 'fields' ] ) );

do_action( 'shop_panels_rendered', 'form' );
```

Other plugins may already use the old name. Fire it for some time with [`do_action_deprecated()`](https://developer.wordpress.org/reference/functions/do_action_deprecated/) or [`apply_filters_deprecated()`](https://developer.wordpress.org/reference/functions/apply_filters_deprecated/). Psalm doesn't report these two.

## Error or info

This is an error only at [error level](https://psalm.dev/docs/running_psalm/error_levels/) 1, the strictest one. At all others it is an info, which Psalm shows only with `--show-info=true`. There are [several ways to silence an issue](index.md#silence-an-issue).
