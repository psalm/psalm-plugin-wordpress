# DeprecatedHook

The hook is deprecated: it still works, but a later version of the code that fires it can remove it. Then your function just never runs. Until then, WordPress warns you at most in debug mode (`WP_DEBUG`).

## Example

The comment shows what Psalm prints:

```php
// DeprecatedHook: Hook "allowed_block_types" is deprecated, use "allowed_block_types_all"
add_filter( 'allowed_block_types', 'shop_allowed_blocks' );
```

Use the replacement. Check its arguments, they can differ from the old ones: the second one is a `WP_Block_Editor_Context` here, not the post.

```php
add_filter( 'allowed_block_types_all', 'shop_allowed_blocks' );

/**
 * @param bool|string[] $blocks
 * @return bool|string[]
 */
function shop_allowed_blocks( $blocks ) {
    return is_array( $blocks ) ? [ ...$blocks, 'shop/price' ] : $blocks;
}
```

## A hook of a plugin or of your project

The message names no replacement:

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

Your code must also work with an older version of WordPress or of the plugin that fires the hook, which doesn't have the replacement yet. Use the old hook only for that version: a newer one fires both hooks, and your function would run twice.

For a hook of WordPress, Psalm recognizes this. It doesn't report the old hook in a file that also names the replacement, or that has the version of the deprecation in quotes:

```php
if ( version_compare( get_bloginfo( 'version' ), '5.8', '<' ) ) {
    add_filter( 'allowed_block_types', 'shop_allowed_blocks' );
} else {
    add_filter( 'allowed_block_types_all', 'shop_allowed_blocks' );
}
```

For the hook of a plugin, silence the issue for that call:

```php
if ( version_compare( (string) get_option( 'shop_version' ), '2.0', '<' ) ) {
    /** @psalm-suppress DeprecatedHook */
    add_action( 'shop_paid', 'shop_send_invoice' );
}
```

There are [more ways to silence an issue](index.md#silence-an-issue), for example for a whole directory.

## Limits

Psalm doesn't report:

* most hooks that WordPress deprecated without naming a replacement, such as `delete_blog`
* a hook of WordPress in a file that names the replacement or has the version of the deprecation in quotes, even if that code is about something else. Comments don't count.
* `remove_action()`, `remove_filter()`, `remove_all_actions()` and `remove_all_filters()`: they remove the callback of somebody else, who chose the hook
* `has_action()` and `has_filter()`: they only ask whether the hook is still used
