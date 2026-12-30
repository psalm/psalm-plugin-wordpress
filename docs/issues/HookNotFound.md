# HookNotFound

The end of the message says what is wrong:

* `not found. Did you mean "..."?`: Psalm doesn't know the hook, but knows one with almost the same name. This is probably a typo. WordPress accepts any name without an error, so your function just never runs.
* `is an action not a filter`, or the other way around: you used `add_filter()` for an action, or `add_action()` for a filter. WordPress still runs your function, but Psalm can't check whether its parameters and its return value fit the hook.
* `not found` without a suggestion: Psalm doesn't know the hook, and your project [reports every unknown hook](#every-unknown-hook).

Psalm checks the same in `remove_action()`, `has_filter()` and similar functions.

## Example

The comments show what Psalm prints:

```php
// HookNotFound: Hook "save_posts" not found. Did you mean "save_post"?
add_action( 'save_posts', 'shop_clear_price' );

// HookNotFound: Hook "pre_get_posts" is an action not a filter
add_filter( 'pre_get_posts', 'shop_add_products' );
```

Correct the name, or use the other function:

```php
add_action( 'save_post', 'shop_clear_price' );
add_action( 'pre_get_posts', 'shop_add_products' );

function shop_clear_price( int $post_id ): void {
    delete_transient( "shop_price_$post_id" );
}

function shop_add_products( WP_Query $query ): void {
    if ( $query->is_main_query() && $query->is_home() ) {
        $query->set( 'post_type', [ 'post', 'product' ] );
    }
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
