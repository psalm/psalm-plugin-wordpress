# MissingCapabilityCheck

A callback of `wp_ajax_*` or `admin_post_*` changes data, such as an option, a post or a table, but neither it nor a function it calls checks what the user may do. WordPress itself only checks that somebody is logged in, and that can be a subscriber.

A nonce doesn't replace the check: a user can have a valid nonce without having the right to do this.

## Example

The comment shows what Psalm prints. Here every user who gets the nonce can change the price:

```php
add_action( 'wp_ajax_shop_set_price', 'shop_set_price' );

// MissingCapabilityCheck: The callback of "wp_ajax_shop_set_price" changes data, but neither it
// nor a function it calls checks what the user may do. A nonce does not replace that check. Call
// current_user_can() first
function shop_set_price(): void {
    check_ajax_referer( 'shop_set_price' );
    update_option( 'shop_price', absint( $_POST['price'] ) );
}
```

Check the [capability](https://wordpress.org/documentation/article/roles-and-capabilities/) that a user needs for this, as this callback for the currency does:

```php
add_action( 'wp_ajax_shop_set_currency', 'shop_set_currency' );

function shop_set_currency(): void {
    check_ajax_referer( 'shop_set_currency' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( null, 403 );
    }

    update_option( 'shop_currency', wp_unslash( $_POST['currency'] ) );
}
```

## When it is not a mistake

Maybe every logged-in user may change this data, or your site gives the nonce only to users who may. Psalm also doesn't see a check in a callback of `admin_init`, or in the code that calls the function with `add_action()`. It sees one before `add_action()` in the same function or file, also in a condition such as `if ( shop_can_manage() )`.

## Silence the issue

Put `/** @psalm-suppress MissingCapabilityCheck */` above the function of the callback. Only if the callback is a closure, put it above `add_action()`. There are [more ways to silence an issue](index.md#silence-an-issue), for example for a whole directory.

## Limits

Psalm doesn't report a callback that looks at the current user in any way, such as with `get_current_user_id()` or `$this->user`, because users may change their own data. The same is true for a signature that is checked with `hash_equals()`. There is no option for your own check functions, because Psalm follows them.

The [limits of `MissingNonceCheck`](MissingNonceCheck.md#limits) are the same here.
