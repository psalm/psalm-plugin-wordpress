<?php // each form of a callback of wp_ajax_* or admin_post_* is read

namespace NonceCheck\Callbacks;

add_action('wp_ajax_nonce_by_name', __NAMESPACE__ . '\delete_by_name');
add_action('wp_ajax_nonce_first_class', delete_first_class(...));
add_action('wp_ajax_nonce_closure', static function (): void { update_option('nonce_shop', $_POST['id']); }); // error: MissingNonceCheck "The callback of "wp_ajax_nonce_closure" changes data without checking a nonce. Another site can make a logged-in user send this request. Call check_ajax_referer() first"
add_action('admin_post_nonce_arrow', static fn(): mixed => update_option('nonce_shop', $_POST['id'])); // error: MissingNonceCheck "The callback of "admin_post_nonce_arrow" changes data without checking a nonce. Another site can make a logged-in user send this request. Call check_admin_referer() first"

function delete_by_name(): void // error: MissingNonceCheck "wp_ajax_nonce_by_name"
{
    nocache_headers();
    update_option('nonce_shop', $_POST['id']);
    wp_send_json_success(strlen('done'));
}

function delete_first_class(): void { update_option('nonce_shop', $_POST['id']); } // error: MissingNonceCheck "wp_ajax_nonce_first_class"

class Orders
{
    public function __construct()
    {
        add_action('wp_ajax_nonce_this', [$this, 'deleteByThis']);
        add_action('wp_ajax_nonce_method_first_class', $this->deleteFirstClass(...));
        add_action('wp_ajax_nonce_overridden', [$this, 'deleteOverridden']);
    }

    public function deleteByThis(): void { update_option('nonce_shop', $_POST['id']); } // error: MissingNonceCheck "wp_ajax_nonce_this"

    public function deleteFirstClass(): void { update_option('nonce_shop', $_POST['id']); } // error: MissingNonceCheck "wp_ajax_nonce_method_first_class"

    public static function deleteByClass(): void { update_option('nonce_shop', $_POST['id']); } // error: MissingNonceCheck "wp_ajax_nonce_class"

    public static function deleteByString(): void { update_option('nonce_shop', $_POST['id']); } // error: MissingNonceCheck "wp_ajax_nonce_string"

    public function deleteInherited(): void { update_option('nonce_shop', $_POST['id']); } // error: MissingNonceCheck "wp_ajax_nonce_inherited"

    // the method of the child checks
    public function deleteOverridden(): void { update_option('nonce_shop', $_POST['id']); }
}

final class CheckedOrders extends Orders
{
    #[\Override]
    public function deleteOverridden(): void
    {
        check_ajax_referer('nonce_orders');
        parent::deleteOverridden();
    }
}

add_action('wp_ajax_nonce_class', [Orders::class, 'deleteByClass']);
add_action('wp_ajax_nonce_string', 'NonceCheck\Callbacks\Orders::deleteByString');
add_action('wp_ajax_nonce_inherited', [CheckedOrders::class, 'deleteInherited']);

trait DeletesCoupons
{
    public function __construct()
    {
        add_action('wp_ajax_nonce_trait', [$this, 'deleteInTrait']);
        add_action('wp_ajax_nonce_trait_overridden', [$this, 'deleteOwn']);
    }

    public function deleteInTrait(): void { update_option('nonce_shop', $_POST['id']); } // error: MissingNonceCheck "wp_ajax_nonce_trait"

    // the class has its own method, which checks
    public function deleteOwn(): void { update_option('nonce_shop', $_POST['id']); }
}

final class Coupons
{
    use DeletesCoupons;

    public function deleteOwn(): void
    {
        check_ajax_referer('nonce_coupons');
        update_option('nonce_shop', $_POST['id']);
    }
}
