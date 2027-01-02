<?php // a callback with keys is unknown: for the first hook PHP runs NonceKeyedOrders::nonceKeyedSave()

final class NonceKeyedSave
{
    public static function nonceKeyedOrders(): void { update_option('nonce_shop', $_POST['id']); } // error: MissingNonceCheck "wp_ajax_nonce_list"
}

final class NonceKeyedOrders
{
    public static function nonceKeyedSave(): void { check_ajax_referer('nonce_orders'); update_option('nonce_shop', $_POST['id']); }
}

add_action('wp_ajax_nonce_keyed', [1 => 'nonceKeyedSave', 0 => NonceKeyedOrders::class]);
add_action('wp_ajax_nonce_list', [NonceKeyedSave::class, 'nonceKeyedOrders']);
