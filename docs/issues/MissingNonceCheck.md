# MissingNonceCheck

A callback of `wp_ajax_*` or `admin_post_*` changes data, such as an option, a post or a table, but neither it nor a function it calls checks a nonce. Another site can then make the browser of a logged-in user send the request, for example with a hidden form (CSRF).

## Example

The comment shows what Psalm prints. Here an administrator who opens the wrong page deletes an order:

```php
add_action( 'wp_ajax_shop_delete_order', 'shop_delete_order' );

// MissingNonceCheck: The callback of "wp_ajax_shop_delete_order" changes data, but neither it
// nor a function it calls checks a nonce. Another site can make a logged-in user send this
// request. Call check_ajax_referer() first
function shop_delete_order(): void {
    if ( current_user_can( 'manage_options' ) ) {
        global $wpdb;
        $wpdb->delete( $wpdb->prefix . 'shop_orders', [ 'id' => absint( $_POST['id'] ) ] );
    }
}
```

Check a nonce first, as this callback for coupons does. Your page has to send it: create it with `wp_create_nonce( 'shop_delete_coupon' )` and add it to the request as `_ajax_nonce`.

```php
add_action( 'wp_ajax_shop_delete_coupon', 'shop_delete_coupon' );

function shop_delete_coupon(): void {
    check_ajax_referer( 'shop_delete_coupon' );
    if ( current_user_can( 'manage_options' ) ) {
        global $wpdb;
        $wpdb->delete( $wpdb->prefix . 'shop_coupons', [ 'id' => absint( $_POST['id'] ) ] );
    }
}
```

A nonce doesn't say what the user may do, so you also need `current_user_can()`: see [`MissingCapabilityCheck`](MissingCapabilityCheck.md).

## When it is not a mistake

Psalm looks for the check only in the callbacks of the hook and in what they call. It doesn't see a check around `add_action()` or in a callback of `admin_init`, or a token of your own that you compare with `===`. Silence the issue there.

## Silence the issue

Put `/** @psalm-suppress MissingNonceCheck */` above the function of the callback. Only if the callback is a closure, put it above `add_action()`. There are [more ways to silence an issue](index.md#silence-an-issue), for example for a whole directory.

## Limits

Psalm reports nothing if it can't follow a call, such as `$service->save()`, `apply_filters()` or a function that only the stubs of another plugin declare, or if [`useDefaultStubs`](../configuration.md) is `false`. It also skips:

* callbacks for visitors who are not logged in (`wp_ajax_nopriv_*`)
* callbacks and functions with a name such as `get_rates` or `load_rates`, because they mostly store only what they read
* hooks with `dismiss` or `notice` in the name
* options and user values that get a fixed value
