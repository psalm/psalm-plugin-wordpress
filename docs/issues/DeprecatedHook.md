# DeprecatedHook

The hook is deprecated: it still works, but a later version of WordPress or of the plugin that fires it can remove it. Then your function just never runs. Until then, WordPress shows a notice at most in debug mode (`WP_DEBUG`).

A hook is deprecated if it is fired with `do_action_deprecated()` or `apply_filters_deprecated()`, or if the comment above the call that fires it has a `@deprecated` tag.

## Example

The comments on this page show what Psalm prints:

```php
function shop_pay_order( int $order_id ): void {
    // since version 2.0, "shop_order_paid" replaces "shop_paid"
    do_action_deprecated( 'shop_paid', [ $order_id ], '2.0', 'shop_order_paid' );
    do_action( 'shop_order_paid', $order_id );
}

// DeprecatedHook: Hook "shop_paid" is deprecated
add_action( 'shop_paid', 'shop_send_invoice' );
```

Use the replacement. It is the 4th argument of `do_action_deprecated()`, or the `@deprecated` tag names it:

```php
add_action( 'shop_order_paid', 'shop_send_invoice' );

function shop_send_invoice( int $order_id ): void {
    wp_mail( 'orders@example.org', 'Invoice', "Order $order_id is paid." );
}
```

## If you fire the hook yourself

Psalm also reports `do_action()` and `apply_filters()` with a deprecated hook, because plugins that still use the hook then get no notice from WordPress:

```php
/** @deprecated 2.0 Use "shop_loaded" */
// DeprecatedHook: Hook "shop_init" is deprecated. If you still need this, check if there is
// a replacement for it. Otherwise, if this is a 3rd party action, you can remove it. If it is
// your own/custom, please use "do_action_deprecated" here instead and add an
// "@deprecated new" comment in the phpdoc
do_action( 'shop_init' );
```

Fire the old hook with `do_action_deprecated()`, and the new one next to it:

```php
do_action_deprecated( 'shop_init', [], '2.0', 'shop_loaded' );
do_action( 'shop_loaded' );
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
