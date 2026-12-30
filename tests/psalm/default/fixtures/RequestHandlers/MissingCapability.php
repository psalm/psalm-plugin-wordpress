<?php // a callback that changes data without a look at the user is reported, also if it checks a nonce

namespace RequestHandlers\MissingCapability;

add_action('wp_ajax_capability_set_price', __NAMESPACE__ . '\set_price');

function set_price(): void // error: MissingCapabilityCheck "The callback of "wp_ajax_capability_set_price" changes data, but neither it nor a function it calls checks what the user may do. A nonce does not replace that check. Call current_user_can() first"
{
    check_ajax_referer('capability_shop');
    save();
}

function save(): void
{
    update_option('capability_shop', wp_unslash($_POST['value']));
}

function check_user(): void
{
    if (! current_user_can('manage_options')) {
        wp_die();
    }
}

add_action('wp_ajax_capability_in_function', static function (): void {
    check_ajax_referer('capability_shop');
    check_user();
    save();
});

// a nonce function of the project is followed, as it can check the user too
function verify_nonce(): void
{
    check_ajax_referer('capability_shop');
}

function verify_nonce_and_user(): void
{
    verify_nonce();
    check_user();
}

add_action('wp_ajax_capability_after_nonce', static function (): void { // error: MissingCapabilityCheck
    verify_nonce();
    save();
});
add_action('wp_ajax_capability_with_nonce', static function (): void {
    verify_nonce_and_user();
    save();
});

function verify_with(object $verifier): void
{
    /** @psalm-suppress MixedMethodCall */
    $verifier->verify_nonce();
}

add_action('wp_ajax_capability_with_unknown_nonce', static function (): void {
    verify_with(new \stdClass());
    save();
});

// the first callback ends the request
add_action('wp_ajax_capability_before', __NAMESPACE__ . '\check_user', 5);
add_action('wp_ajax_capability_before', static function (): void {
    check_ajax_referer('capability_shop');
    save();
});

// only some users have the callback. It still needs a nonce.
add_action('admin_init', static function (): void {
    add_action('wp_ajax_capability_too_early', static function (): void { // error: MissingCapabilityCheck
        check_ajax_referer('capability_shop');
        save();
    });
    if (! current_user_can('manage_options')) {
        return;
    }

    add_action('wp_ajax_capability_registered', static function (): void { // error: MissingNonceCheck
        save();
    });
});

// the condition can be in a function of the project, or in one that can't be followed
function can_manage(): bool
{
    return current_user_can('manage_options');
}

function is_active(): bool
{
    return (bool) get_option('capability_active');
}

function register(): void
{
    if (! is_active()) {
        return;
    }

    add_action('wp_ajax_capability_if_active', static function (): void { // error: MissingCapabilityCheck
        check_ajax_referer('capability_shop');
        save();
    });
    if (can_manage()) {
        add_action('wp_ajax_capability_if_allowed', static function (): void {
            check_ajax_referer('capability_shop');
            save();
        });
    }
}

/** @param callable(): bool $condition */
function register_if_unknown(callable $condition): void
{
    if (! $condition()) {
        return;
    }

    add_action('wp_ajax_capability_if_unknown', static function (): void {
        check_ajax_referer('capability_shop');
        save();
    });
}

function register_for_role(): void
{
    /** @var \WP_User $current_user */
    global $current_user;
    if (in_array('administrator', $current_user->roles, true)) {
        add_action('wp_ajax_capability_if_role', static function (): void {
            check_ajax_referer('capability_shop');
            save();
        });
    }
}

// who has the signed link may do this
add_action('admin_post_capability_signed', static function (): void {
    if (is_string($_GET['key']) && hash_equals(wp_hash('capability'), $_GET['key'])) {
        save();
    }
});

add_action('wp_ajax_capability_member', static function (): void {
    check_ajax_referer('capability_shop');
    is_user_member_of_blog() || wp_die();
    save();
});

// users change their own data
final class Profile
{
    private int $userId = 1;

    public function __construct()
    {
        add_action('wp_ajax_capability_color', static function (): void {
            check_ajax_referer('capability_shop');
            update_user_meta(get_current_user_id(), 'color', wp_unslash($_POST['color']));
        });
        add_action('wp_ajax_capability_size', [$this, 'saveSize']);
        add_action('wp_ajax_capability_color_of_another_user', static function (): void { // error: MissingCapabilityCheck
            check_ajax_referer('capability_shop');
            $user_id = is_numeric($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
            update_user_meta($user_id, 'color', wp_unslash($_POST['color']));
        });
    }

    public function saveSize(): void
    {
        check_ajax_referer('capability_shop');
        update_user_meta($this->userId, 'size', wp_unslash($_POST['size']));
    }
}
