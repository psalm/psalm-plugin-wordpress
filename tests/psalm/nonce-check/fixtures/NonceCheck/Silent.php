<?php // silent if the callback can have a check or needs none

namespace NonceCheck\Silent;

use function add_action as on;

const SELECT_SHOP = 'SELECT ID FROM shop WHERE ID = %d AND name = %s';
const SAVE = 'save';

function verify(): void {}

function can_delete(int $id): bool { return wp_verify_nonce((string) $id, 'nonce_shop') !== false; }

// has the name of a function of WordPress
function wp_cache_flush(): void {}

final class Guard
{
    public static function check(): void {}

    public static function register(): void { add_action('wp_ajax_nonce_class_' . __CLASS__, [self::class, 'check'], 1); }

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
add_action('wp_ajax_nonce_password', static function (): void { check_password_reset_key('key', 'admin'); update_option('nonce_shop', $_POST['id']); });
add_action('wp_ajax_nonce_template', static function (): void { load_template(__DIR__ . '/check.php'); update_option('nonce_shop', $_POST['id']); });
add_action('wp_ajax_nonce_compared', static function (): void { if ($_POST['nonce'] === wp_create_nonce('shop_save')) { update_option('nonce_shop', $_POST['id']); } });
add_action('wp_ajax_nonce_function', static function (): void { verify(); update_option('nonce_shop', $_POST['id']); });
add_action('wp_ajax_nonce_namespaced', static function (): void { wp_cache_flush(); update_option('nonce_shop', $_POST['id']); });
add_action('wp_ajax_nonce_constructor', static function (): void { new Guard(); update_option('nonce_shop', $_POST['id']); });
add_action('wp_ajax_nonce_static_call', static function (): void { Guard::check(); update_option('nonce_shop', $_POST['id']); });
add_action('wp_ajax_nonce_unknown', static function (): void { missing_check(); update_option('nonce_shop', $_POST['id']); }); // error: UndefinedFunction
add_action('wp_ajax_nonce_unknown_method', static function (): void { global $wpdb; $wpdb->missing_check(); update_option('nonce_shop', $_POST['id']); }); // error: UndefinedMethod
add_action('wp_ajax_nonce_filter', static function (): void { update_option('nonce_shop', array_filter(wp_parse_id_list($_POST['ids']), 'NonceCheck\Silent\can_delete')); });
add_action('wp_ajax_nonce_map_deep', static function (): void { update_option('nonce_shop', map_deep($_POST['ids'], __NAMESPACE__ . '\can_delete')); });
add_action('wp_ajax_nonce_map', static function (): void { update_option('nonce_shop', array_map('absint', array_filter((array) $_POST['ids']))); }); // error: MissingNonceCheck
add_action('wp_ajax_nonce_args', static function (): void { $args = [wp_parse_id_list($_POST['ids']), 'NonceCheck\Silent\can_delete']; update_option('nonce_shop', array_filter(...$args)); });
add_action('wp_ajax_nonce_action', static function (): void { do_action('nonce_before_delete'); update_option('nonce_shop', $_POST['id']); });
add_action('wp_ajax_nonce_include', static function (): void { require_once ABSPATH . 'wp-admin/includes/post.php'; update_option('nonce_shop', $_POST['id']); });
add_action('wp_ajax_nonce_hooking', static function (): void { add_action('save_post', static function (int $id): void { update_post_meta($id, 'nonce_shop', $_POST['id']); }); });
add_action('wp_ajax_nonce_commands', static function (): void { wp_send_json_success(array_keys(['remove' => static fn(): mixed => wp_delete_post(absint($_POST['id']))])); });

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
Add_Action('wp_ajax_nonce_case', '__return_null', 5); // error: WrongCaseFunction
add_action('wp_ajax_nonce_case', static function (): void { update_option('nonce_shop', $_POST['id']); });
add_action('wp_ajax_nonce_unpacked', ...['__return_null', 5]);
add_action('wp_ajax_nonce_unpacked', static function (): void { update_option('nonce_shop', $_POST['id']); });
on('wp_ajax_nonce_only_alias', static function (): void { update_option('nonce_shop', $_POST['id']); }); // error: MissingNonceCheck
add_action('wp_ajax_nonce_twice', __NAMESPACE__ . '\delete_twice');
add_action('wp_ajax_nonce_twice', __NAMESPACE__ . '\delete_twice', 20);
function delete_twice(): void { update_option('nonce_shop', $_POST['id']); } // error: MissingNonceCheck

// the value of a constant in the name is not always known, so the first callback can run for any hook that fits
on('wp_ajax_nonce_order_' . SAVE, static function (): void { check_ajax_referer('nonce_shop'); }, 1);
add_action('wp_ajax_nonce_order_save', static function (): void { update_option('nonce_shop', $_POST['id']); });
add_action('admin_post_nonce_order_save', static function (): void { update_option('nonce_shop', $_POST['id']); }); // error: MissingNonceCheck

add_action('wp_ajax_nonce_class_' . Guard::class, static function (): void { update_option('nonce_shop', $_POST['id']); });

// public on purpose
add_action('wp_ajax_nopriv_nonce_vote[1]', '__return_null');
add_action('wp_ajax_nonce_vote[1]', static function (): void { update_post_meta(1, 'vote', absint($_POST['vote'])); });
add_action('wp_ajax_nopriv_nonce_vote', '__return_null');
add_action('wp_ajax_nonce_vote', static function (): void { update_post_meta(1, 'vote', absint($_POST['vote'])); });
add_action('admin_post_nopriv_nonce_signup', static function (): void { update_post_meta(1, 'vote', absint($_POST['vote'])); });
add_action('wp_ajax_nopriv_nonce_rating_' . SAVE, '__return_null');
add_action('wp_ajax_nonce_rating_save', static function (): void { update_post_meta(1, 'rating', absint($_POST['rating'])); });
add_action('admin_post_nonce_signout', static function (): void { update_post_meta(1, 'vote', absint($_POST['vote'])); }); // error: MissingNonceCheck

add_action('wp_ajax_nonce_dismiss_tip', static function (): void { update_option('nonce_tip', wp_unslash($_POST['id'])); });
add_action('wp_ajax_nonce_hide_tip', static function (): void { update_option('nonce_tip', wp_unslash($_POST['id'])); }); // error: MissingNonceCheck

add_action('wp_ajax_nonce_seen', static function (): void { if (! isset($_POST['seen'])) { return; } update_option('nonce_seen', time()); delete_option('nonce_hint'); update_user_meta(get_current_user_id(), 'nonce_seen', 1); });
add_action('wp_ajax_nonce_cache', static function (): void { $count = count_users(); update_option('nonce_count', $count); wp_send_json_success($count); });
add_action('wp_ajax_nonce_color', static function (): void { update_user_meta(get_current_user_id(), 'nonce_color', wp_unslash($_POST['color'])); }); // error: MissingNonceCheck

// WordPress checks the requests of its own hooks
add_action('wp_ajax_query-themes', static function (): void { update_option('nonce_shop', $_POST['id']); });

// no request: WordPress or the project fires these hooks by their names
add_action('wp_ajax_crop_image_pre_save', static function (): void { update_option('nonce_shop', $_POST['id']); });
add_action('wp_ajax_cropped_attachment_id', static function (int $id): int { update_post_meta($id, 'nonce_crop', $_POST['id']); return $id; });
add_action('wp_ajax_nonce_total', static function (int $total): int { update_option('nonce_total', $_POST['id']); return $total; });
echo (int) apply_filters('wp_ajax_nonce_total', 1);

// add_action() calls add_filter(), so WordPress runs both
add_filter('wp_ajax_nonce_filtered', '__return_null');
add_action('wp_ajax_nonce_filtered', static function (): void { update_option('nonce_shop', $_POST['id']); });

// no action, so no request: WordPress has this filter
add_filter('admin_post_thumbnail_html', static function (string $html): string { update_option('nonce_thumbnail', $_POST['id']); return $html; });

add_action('wp_ajax_nonce_insert', static function (): void { global $wpdb; $name = $wpdb->get_var($wpdb->prepare("SELECT post_name FROM {$wpdb->posts} WHERE ID = %d", absint($_POST['id']))); $wpdb->insert($wpdb->posts, ['post_name' => $name]); wp_send_json_success($wpdb->insert_id); }); // error: MissingNonceCheck
add_action('wp_ajax_nonce_select', static function (): void { global $wpdb; $wpdb->query($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE ID = %d", absint($_POST['id']))); });
add_action('wp_ajax_nonce_delete', static function (): void { global $wpdb; if (isset($_POST['all'])) { $wpdb->query("DELETE FROM {$wpdb->posts}"); } }); // error: MissingNonceCheck
add_action('wp_ajax_nonce_delete_one', static function (): void { global $wpdb; $id = absint($_POST['id']); $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->posts} WHERE ID = %d", $id)); }); // error: MissingNonceCheck
add_action('wp_ajax_nonce_concat', static function (): void { global $wpdb; $id = absint($_POST['id']); $wpdb->query('DELETE FROM ' . $wpdb->posts . ' WHERE ID = ' . $id); }); // error: MissingNonceCheck
// the query is not known, and "delete" is a value of it
add_action('wp_ajax_nonce_prepared', static function (): void { global $wpdb; $sql = "SELECT ID FROM {$wpdb->posts} WHERE ID = %d AND post_name = %s"; $wpdb->query($wpdb->prepare($sql, absint($_POST['id']), 'delete') . ' LIMIT 1'); });
add_action('wp_ajax_nonce_constant', static function (): void { global $wpdb; $wpdb->query($wpdb->prepare(SELECT_SHOP, absint($_POST['id']), 'delete')); });

/** @psalm-suppress MissingNonceCheck */
function delete_suppressed(): void { update_option('nonce_shop', $_POST['id']); }

add_action('wp_ajax_nonce_suppressed', __NAMESPACE__ . '\delete_suppressed');

/** @psalm-suppress MissingNonceCheck */
add_action('wp_ajax_nonce_suppressed_closure', static function (): void { update_option('nonce_shop', $_POST['id']); });
