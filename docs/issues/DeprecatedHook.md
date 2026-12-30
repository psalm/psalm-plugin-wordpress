# DeprecatedHook

The hook is deprecated: it still works, but a later version of WordPress or of the plugin that fires it can remove it. Then your function just never runs. Until then, WordPress warns you only in debug mode (`WP_DEBUG`), and for some hooks not even there.

A hook is deprecated if it is fired with `do_action_deprecated()` or `apply_filters_deprecated()`, or if the comment above the call that fires it has a `@deprecated` tag.

## Example

The comment that starts with `DeprecatedHook` shows what Psalm prints:

```php
function shop_pay_order( int $order_id ): void {
    // since version 2.0, "shop_order_paid" replaces "shop_paid"
    do_action_deprecated( 'shop_paid', [ $order_id ], '2.0', 'shop_order_paid' );
    do_action( 'shop_order_paid', $order_id );
}

// DeprecatedHook: Hook "shop_paid" is deprecated
add_action( 'shop_paid', 'shop_send_invoice' );
```

To find the replacement, search the code of WordPress and of your plugins for the name of the hook in quotes, here `'shop_paid'`. The call that fires the hook names the replacement, if there is one: as the 4th argument of `do_action_deprecated()` or `apply_filters_deprecated()`, or in the `@deprecated` tag above the call.

Then use the replacement:

```php
add_action( 'shop_order_paid', 'shop_send_invoice' );

function shop_send_invoice( int $order_id ): void {
    wp_mail( 'orders@example.org', 'Invoice', "Order $order_id is paid." );
}
```

## If you fire the hook yourself

Psalm also reports `do_action()` and `apply_filters()` with a deprecated hook, because plugins that still use the hook then get no notice from WordPress:

```php
/** @deprecated 2.0 Use "shop_cache_emptied" */
// DeprecatedHook: Hook "shop_clear_cache" is deprecated. If you still need this, check if there is
// a replacement for it. Otherwise, if this is a 3rd party action, you can remove it. If it is
// your own/custom, please use "do_action_deprecated" here instead and add an
// "@deprecated new" comment in the phpdoc
do_action( 'shop_clear_cache', 'products' );
```

Fire the old hook with `do_action_deprecated()`, which takes the arguments as an array, and the new one next to it:

```php
do_action_deprecated( 'shop_clear_cache', [ 'products' ], '2.0', 'shop_cache_emptied' );
do_action( 'shop_cache_emptied', 'products' );
```

For a filter, use `apply_filters_deprecated()`.

## When it is not a mistake

Your code also supports old versions that don't have the replacement yet. Silence the issue for that call:

```php
if ( version_compare( (string) get_option( 'shop_version' ), '2.0', '<' ) ) {
    /** @psalm-suppress DeprecatedHook */
    add_action( 'shop_paid', 'shop_send_invoice' );
}
```

There are [more ways to silence an issue](index.md#silence-an-issue), for example for a whole directory.
