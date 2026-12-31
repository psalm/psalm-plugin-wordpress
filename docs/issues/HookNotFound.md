# HookNotFound

The end of the message says what is wrong:

* `not found. Did you mean "..."?`: Psalm doesn't know the hook, but knows one with almost the same name. This is probably a typo. WordPress accepts any name without an error, so your function just never runs.
* `is an action not a filter`, or the other way around: `did_action()` or `did_filter()` uses a hook of the other kind, so it always returns 0. `add_action()`, `add_filter()` and similar functions work with both kinds, as in WordPress. `do_action()` and `apply_filters()` aren't reported either: they can fire a name that is also a hook of the other kind, even one of WordPress.
* `not found` without a suggestion: Psalm doesn't know the hook, and your project [reports every unknown hook](#every-unknown-hook).

Psalm checks the name also in `remove_action()`, `has_filter()` and similar functions.

## Example

The comments show what Psalm prints:

```php
// HookNotFound: Hook "save_posts" not found. Did you mean "save_post"?
add_action( 'save_posts', 'shop_clear_price' );

// HookNotFound: Hook "the_content" is a filter not an action
if ( did_action( 'the_content' ) ) {
    wp_enqueue_style( 'shop-content' );
}
```

Correct the name, or use the other function:

```php
add_action( 'save_post', 'shop_clear_price' );

if ( did_filter( 'the_content' ) ) {
    wp_enqueue_style( 'shop-content' );
}

function shop_clear_price( int $post_id ): void {
    delete_transient( "shop_price_$post_id" );
}
```

## When it is not a mistake

The hook exists, but Psalm doesn't see the code that fires it. If that code is in another plugin, [add the hooks of that plugin](../hooks.md#add-the-hooks-of-another-plugin). Psalm then also checks the parameters of your function.

If you can't add the hook, silence the issue. Here other plugins fire `shop_purge_cache`, and Psalm takes it for a typo of `shop_purged_cache`:

```php
/** @psalm-suppress HookNotFound */
add_action( 'shop_purge_cache', 'shop_delete_products_cache' );

function shop_delete_products_cache(): void {
    delete_transient( 'shop_products' );
    do_action( 'shop_purged_cache' );
}
```

There are [more ways to silence an issue](index.md#silence-an-issue), for example for a whole directory.

## Every unknown hook

With the option [`reportAllUnknownHooks`](../hooks.md#unknown-hooks), Psalm reports each hook that it doesn't know, not only likely typos. This includes hooks that WordPress deprecated, such as `allowed_block_types`. Use the replacement, here `allowed_block_types_all`.
