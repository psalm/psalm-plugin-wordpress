# DeprecatedHook

The hook is deprecated: it still works, but a later version of the code that fires it can remove it. Then your function just never runs. Until then, WordPress warns you at most in debug mode (`WP_DEBUG`).

## Example

The comment shows what Psalm prints:

```php
// DeprecatedHook: Hook "shop_paid" is deprecated
add_action( 'shop_paid', 'shop_send_invoice' );
```

To find the replacement, search your project and your plugins for the name of the hook in quotes, here `'shop_paid'`. The call that fires the hook names the replacement, if there is one. It is the 4th argument of `do_action_deprecated()` or `apply_filters_deprecated()`, or stands in the `@deprecated` tag above the call:

```php
function shop_pay_order( int $order_id ): void {
    do_action_deprecated( 'shop_paid', [ $order_id ], '2.0', 'shop_order_paid' );
    do_action( 'shop_order_paid', $order_id );
}
```

Then use the replacement. Check its arguments, they can differ from the old ones:

```php
add_action( 'shop_order_paid', 'shop_send_invoice' );

function shop_send_invoice( int $order_id ): void {
    wp_mail( 'orders@example.org', 'Invoice', "Order $order_id is paid." );
}
```

## If you fire the hook yourself

Psalm also reports `do_action()` and `apply_filters()` with a deprecated hook, because plugins that still use the hook then get no notice from WordPress:

```php
// DeprecatedHook: Hook "shop_clear_cache" is deprecated. If you still need this, check if there is
// a replacement for it. Otherwise, if this is a 3rd party action, you can remove it. If it is
// your own/custom, please use "do_action_deprecated" here instead and add an
// "@deprecated new" comment in the phpdoc
/** @deprecated 2.0 Use "shop_cache_emptied" */
do_action( 'shop_clear_cache', 'products' );
```

If the hook is yours, fire it with `do_action_deprecated()`, which takes the arguments as an array, and the new one next to it, as `shop_pay_order()` does above. For a filter, use `apply_filters_deprecated()`. If the hook is not yours, fire only its replacement.

Psalm doesn't report these calls if your project already gives the notice, in any file: a call of `do_action_deprecated()`, `apply_filters_deprecated()` or a function such as `_deprecated_hook()` that names the hook itself, not only through a variable. An `@deprecated` tag alone gives no notice.

## When it is not a mistake

Your code must also work with an older version of the plugin that fires the hook, which doesn't have the replacement yet. Use the old hook only for that version: a newer one fires both hooks, and your function would run twice. Silence the issue for that call:

```php
if ( version_compare( (string) get_option( 'shop_version' ), '2.0', '<' ) ) {
    /** @psalm-suppress DeprecatedHook */
    add_action( 'shop_paid', 'shop_send_invoice' );
}
```

There are [more ways to silence an issue](index.md#silence-an-issue), for example for a whole directory.

## Limits

Psalm doesn't know most deprecated hooks of WordPress itself, such as `allowed_block_types`. It reports them only with the option `reportAllUnknownHooks`, as [`HookNotFound`](HookNotFound.md#every-unknown-hook).
