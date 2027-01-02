# MissingNonceCheck

The callback of a `wp_ajax_*` or `admin_post_*` action changes data, such as an option, a post or a table, without checking a nonce. Another site can then make the browser of a logged-in user send the request, for example with a hidden form (CSRF).

## Example

The comment shows what Psalm prints. Here an administrator who opens the wrong page deletes an order:

```php
add_action( 'wp_ajax_shop_delete_order', 'shop_delete_order' );

// MissingNonceCheck: The callback of "wp_ajax_shop_delete_order" changes data without
// checking a nonce. Another site can make a logged-in user send this request. Call
// check_ajax_referer() first
function shop_delete_order(): void {
    global $wpdb;
    $wpdb->delete( $wpdb->prefix . 'shop_orders', [ 'id' => absint( $_POST['id'] ) ] );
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

A nonce doesn't say what the user may do, so you also need `current_user_can()`. Psalm doesn't check that.

## When Psalm stays silent

Psalm reads only the body of the callback. It reports nothing if the body calls one of your functions, or a method or class other than `$wpdb`, because the check can be there.

**No report does not mean that the handler is safe.** There is also no report if [`useDefaultStubs`](../configuration.md) is `false`.

## When it is not a mistake

Psalm doesn't see a check around `add_action()` or in a callback of `admin_init`, or a token of your own that you compare with `===`. Silence the issue at the callback then.

## Silence the issue

Put `/** @psalm-suppress MissingNonceCheck */` above the function of the callback. If the callback is a closure, put it above `add_action()`. There are [more ways to silence an issue](index.md#silence-an-issue), for example for a whole directory.
