<?php // a callback of wp_ajax_* or admin_post_* that changes data without checking a nonce is reported

namespace RequestHandlers\MissingNonce;

add_action('wp_ajax_shop_delete_order', __NAMESPACE__ . '\delete_order');

function delete_order(): void // error: MissingNonceCheck "The callback of "wp_ajax_shop_delete_order" changes data, but neither it nor a function it calls checks a nonce. Another site can make a logged-in user send this request. Call check_ajax_referer() first"
{
    if (current_user_can('delete_posts') && is_numeric($_POST['id'])) {
        wp_delete_post((int) $_POST['id']);
    }
}

add_action('wp_ajax_shop_set_price', set_price(...));

function set_price(): void // error: MissingNonceCheck "wp_ajax_shop_set_price"
{
    if (current_user_can('manage_options')) {
        update_option('shop_price', absint($_POST['price']));
    }
}

abstract class Table
{
    public function __construct()
    {
        add_action('admin_post_shop_rename', [$this, 'rename']);
        add_action('admin_post_shop_clear', [self::class, 'clear']);
        add_action('admin_post_shop_import', function (): void { // error: MissingNonceCheck "admin_post_shop_import"
            require_once ABSPATH . 'wp-admin/includes/post.php';
            self::clear();
        });
    }

    public function rename(): void // error: MissingNonceCheck "Call check_admin_referer() first"
    {
        $this->save(['name' => sanitize_text_field(wp_unslash('x'))]);
    }

    public static function clear(): void // error: MissingNonceCheck "admin_post_shop_clear"
    {
        current_user_can('manage_options') || wp_die();
        global $wpdb;
        $wpdb->query("DELETE FROM {$wpdb->prefix}shop_log");
    }

    /** @param array<string, string> $row */
    private function save(array $row): void
    {
        current_user_can('manage_options') || wp_die();
        global $wpdb;
        $wpdb->update($wpdb->prefix . 'shop', $row, ['id' => absint($_POST['id'])]);
    }
}
