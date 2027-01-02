<?php // silent if the callback can have a check or needs none

namespace NonceCheck\Silent;

use function add_action as on;

const SELECT_SHOP = 'SELECT ID FROM shop WHERE name = %s';
const COUPON = 'nonce_coupon';

function verify(): void {}

function can_delete(int $id): bool { return wp_verify_nonce((string) $id, 'nonce_shop') !== false; }

// has the name of a function of WordPress
function wp_cache_flush(): void {}

final class Guard
{
    public static function check(): void {}

    public function run(): void {}
}

final class ShopDb extends \wpdb
{
    #[\Override]
    public function replace($table, $data, $format = null)
    {
        check_ajax_referer('nonce_shop');

        return parent::replace($table, $data, $format);
    }
}

add_action('wp_ajax_nonce_plain', static function (): void { \wp_cache_flush(); update_option('nonce_shop', $_POST['id']); }); // error: MissingNonceCheck

add_action('wp_ajax_nonce_checked', static function (): void { check_ajax_referer('nonce_shop'); update_option('nonce_shop', $_POST['id']); });
add_action('wp_ajax_nonce_autosave', static function (): void { wp_autosave(['post_id' => 1]); update_option('nonce_shop', $_POST['id']); });
add_action('wp_ajax_nonce_compared', static function (): void { if ($_POST['nonce'] === wp_create_nonce('shop_save')) { update_option('nonce_shop', $_POST['id']); } });
add_action('wp_ajax_nonce_function', static function (): void { verify(); update_option('nonce_shop', $_POST['id']); });
add_action('wp_ajax_nonce_namespaced', static function (): void { wp_cache_flush(); update_option('nonce_shop', $_POST['id']); });
add_action('wp_ajax_nonce_constructor', static function (): void { new Guard(); update_option('nonce_shop', $_POST['id']); });
add_action('wp_ajax_nonce_static_call', static function (): void { Guard::check(); update_option('nonce_shop', $_POST['id']); });
add_action('wp_ajax_nonce_unknown', static function (): void { missing_check(); update_option('nonce_shop', $_POST['id']); }); // error: UndefinedFunction
add_action('wp_ajax_nonce_unknown_method', static function (): void { global $wpdb; $wpdb->missing_check(); update_option('nonce_shop', $_POST['id']); }); // error: UndefinedMethod
add_action('wp_ajax_nonce_filter', static function (): void { foreach (array_filter([1, 2], __NAMESPACE__ . '\can_delete') as $id) { wp_delete_post($id); } });
add_action('wp_ajax_nonce_map', static function (): void { foreach (array_map('absint', array_filter([1, 2])) as $id) { wp_delete_post($id); } }); // error: MissingNonceCheck
add_action('wp_ajax_nonce_action', static function (): void { do_action('nonce_before_delete'); update_option('nonce_shop', $_POST['id']); });
add_action('wp_ajax_nonce_include', static function (): void { require_once ABSPATH . 'wp-admin/includes/post.php'; update_option('nonce_shop', $_POST['id']); });
add_action('wp_ajax_nonce_hooking', static function (): void { add_action('save_post', static function (int $id): void { delete_post_meta($id, 'nonce_shop', $id); }); });
add_action('wp_ajax_nonce_commands', static function (): void { wp_send_json_success(array_keys(['remove' => static fn(int $id): mixed => wp_delete_post($id)])); });

function subscribe(Guard $guard, ShopDb $wpdb, string $name): void
{
    add_action('wp_ajax_nonce_method', static function () use ($guard): void { $guard->run(); update_option('nonce_shop', $_POST['id']); });
    add_action('wp_ajax_nonce_own_wpdb', static function () use ($wpdb): void { $wpdb->replace('shop', ['id' => $_POST['id']]); });
    add_action("wp_ajax_nonce_{$name}", static function (): void { update_option('nonce_shop', $_POST['id']); });
}

// the other callback can check. Twice the same callback is one.
add_action('wp_ajax_nonce_second', '__return_null', 5);
add_action('wp_ajax_nonce_second', static function (): void { update_option('nonce_shop', $_POST['id']); });
on('wp_ajax_nonce_alias', '__return_null', 5);
add_action('wp_ajax_nonce_alias', static function (): void { update_option('nonce_shop', $_POST['id']); });
on('wp_ajax_' . COUPON, '__return_null', 5);
add_action('wp_ajax_nonce_coupon', static function (): void { update_option('nonce_shop', $_POST['id']); });
Add_Action('wp_ajax_nonce_case', '__return_null', 5); // error: WrongCaseFunction
add_action('wp_ajax_nonce_case', static function (): void { update_option('nonce_shop', $_POST['id']); });
add_action('wp_ajax_nonce_unpacked', ...['__return_null', 5]);
add_action('wp_ajax_nonce_unpacked', static function (): void { update_option('nonce_shop', $_POST['id']); });
on('wp_ajax_nonce_only_alias', static function (): void { update_option('nonce_shop', $_POST['id']); }); // error: MissingNonceCheck
add_action('wp_ajax_nonce_twice', __NAMESPACE__ . '\delete_twice');
add_action('wp_ajax_nonce_twice', __NAMESPACE__ . '\delete_twice', 20);
function delete_twice(): void { update_option('nonce_shop', $_POST['id']); } // error: MissingNonceCheck

// public on purpose
add_action('wp_ajax_nopriv_nonce_vote', '__return_null');
add_action('wp_ajax_nonce_vote', static function (): void { update_post_meta(1, 'vote', absint($_POST['vote'])); });
add_action('admin_post_nopriv_nonce_signup', static function (): void { update_post_meta(1, 'vote', absint($_POST['vote'])); });
add_action('admin_post_nonce_signout', static function (): void { update_post_meta(1, 'vote', absint($_POST['vote'])); }); // error: MissingNonceCheck

add_action('wp_ajax_nonce_dismiss_tip', static function (): void { update_option('nonce_tip', wp_unslash($_POST['id'])); });
add_action('wp_ajax_nonce_hide_tip', static function (): void { update_option('nonce_tip', wp_unslash($_POST['id'])); }); // error: MissingNonceCheck

add_action('wp_ajax_nonce_seen', static function (): void { update_option('nonce_seen', time()); delete_option('nonce_hint'); update_user_meta(get_current_user_id(), 'nonce_seen', 1); });
add_action('wp_ajax_nonce_color', static function (): void { update_user_meta(get_current_user_id(), 'nonce_color', wp_unslash($_POST['color'])); }); // error: MissingNonceCheck

// WordPress checks the requests of its own hooks
add_action('wp_ajax_query-themes', static function (): void { update_option('nonce_shop', $_POST['id']); });

// no request: WordPress fires this hook by its name
add_action('wp_ajax_crop_image_pre_save', static function (): void { update_option('nonce_shop', $_POST['id']); });

// add_action() calls add_filter(), so WordPress runs both
add_filter('wp_ajax_nonce_filtered', '__return_null');
add_action('wp_ajax_nonce_filtered', static function (): void { update_option('nonce_shop', $_POST['id']); });

// no action, so no request: WordPress has this filter
add_filter('admin_post_thumbnail_html', static function (string $html): string { update_option('nonce_thumbnail', $html); return $html; });

add_action('wp_ajax_nonce_insert', static function (): void { global $wpdb; $name = $wpdb->get_var("SELECT post_name FROM {$wpdb->posts}"); $wpdb->insert($wpdb->posts, ['post_name' => $name]); wp_send_json_success($wpdb->insert_id); }); // error: MissingNonceCheck
add_action('wp_ajax_nonce_select', static function (): void { global $wpdb; $wpdb->query("SELECT ID FROM {$wpdb->posts}"); });
add_action('wp_ajax_nonce_delete', static function (): void { global $wpdb; $wpdb->query("DELETE FROM {$wpdb->posts}"); }); // error: MissingNonceCheck
add_action('wp_ajax_nonce_delete_one', static function (): void { global $wpdb; $id = get_current_user_id(); $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->posts} WHERE ID = %d", $id)); }); // error: MissingNonceCheck
add_action('wp_ajax_nonce_concat', static function (): void { global $wpdb; $id = get_current_user_id(); $wpdb->query('DELETE FROM ' . $wpdb->posts . ' WHERE ID = ' . $id); }); // error: MissingNonceCheck
// the query is not known, and "delete" is a value of it
add_action('wp_ajax_nonce_prepared', static function (): void { global $wpdb; $sql = "SELECT ID FROM {$wpdb->posts} WHERE post_name = %s"; $wpdb->query($wpdb->prepare($sql, 'delete') . ' LIMIT 1'); });
add_action('wp_ajax_nonce_constant', static function (): void { global $wpdb; $wpdb->query($wpdb->prepare(SELECT_SHOP, 'delete')); });

/** @psalm-suppress MissingNonceCheck */
function delete_suppressed(): void { update_option('nonce_shop', $_POST['id']); }

add_action('wp_ajax_nonce_suppressed', __NAMESPACE__ . '\delete_suppressed');

/** @psalm-suppress MissingNonceCheck */
add_action('wp_ajax_nonce_suppressed_closure', static function (): void { update_option('nonce_shop', $_POST['id']); });
