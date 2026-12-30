<?php // a check anywhere in the calls of the callback, or in another callback of the hook, is enough

namespace RequestHandlers\CheckedNonce;

use function check_ajax_referer as verify_request;

function save(): void
{
    if (current_user_can('manage_options')) {
        update_option('checked_shop', wp_unslash($_POST['value']));
    }
}

function verify(): void
{
    check_ajax_referer('checked_shop');
}

add_action('wp_ajax_checked_directly', static function (): void {
    check_ajax_referer('checked_shop');
    save();
});

add_action('wp_ajax_checked_by_alias', static function (): void {
    verify_request('checked_shop');
    save();
});

add_action('wp_ajax_checked_in_function', static function (): void {
    verify();
    save();
});

trait Verifies
{
    protected function verifyInTrait(): void
    {
        verify();
    }
}

abstract class Base
{
    use Verifies;

    protected function verifyInParent(): void
    {
        verify();
    }
}

final class Ajax extends Base
{
    public function __construct()
    {
        add_action('wp_ajax_checked_in_trait', [$this, 'saveWithTrait']);
        add_action('wp_ajax_checked_in_parent', [$this, 'saveWithParent']);
        add_action('admin_post_checked_nowhere', [$this, 'saveWithoutCheck']);
    }

    public function saveWithTrait(): void
    {
        $this->verifyInTrait();
        save();
    }

    public function saveWithParent(): void
    {
        parent::verifyInParent();
        save();
    }

    public function saveWithoutCheck(): void // error: MissingNonceCheck
    {
        new self();
        save();
    }
}

final class Guard
{
    public function __construct()
    {
        verify();
    }
}

add_action('wp_ajax_checked_in_constructor', static function (): void {
    new Guard();
    save();
});

// the first callback ends the request
add_action('wp_ajax_checked_before', __NAMESPACE__ . '\verify', 5);
add_action('wp_ajax_checked_before', static function (): void {
    save();
});

// add_action() calls add_filter()
add_filter('wp_ajax_checked_in_filter', __NAMESPACE__ . '\verify', 5); // error: HookNotFound
add_action('wp_ajax_checked_in_filter', static function (): void {
    save();
});

// a check for several hooks. A wrapper that adds any callback says nothing about the others.
/** @param callable(): void $callback */
function guard_all(string $name, callable $callback): void
{
    add_action("wp_ajax_checked_loop_{$name}", __NAMESPACE__ . '\verify', 5);
    add_action("wp_ajax_checked_unknown_{$name}", $callback, 5);
    add_action("wp_ajax_{$name}_checked_archive", $callback, 5);
    add_action("wp_ajax_{$name}", $callback);
    add_action("wp_ajax_nopriv_{$name}", $callback);
}

add_action('wp_ajax_checked_loop_save', static function (): void {
    save();
});
add_action('wp_ajax_checked_unknown_save', static function (): void {
    save();
});
add_action('wp_ajax_book_checked_archive', static function (): void {
    save();
});

// a token of its own
add_action('admin_post_checked_token', static function (): void {
    if (is_string($_POST['token']) && hash_equals((string) get_option('checked_token'), $_POST['token'])) {
        save();
    }
});

function has_valid_csrf_key(): bool
{
    return $_POST['key'] === get_option('checked_key');
}

add_action('admin_post_checked_own_key', static function (): void {
    if (has_valid_csrf_key()) {
        save();
    }
});

// to create a nonce is no check
add_action('admin_post_checked_created', static function (): void { // error: MissingNonceCheck
    save();
    wp_send_json(wp_create_nonce('checked_shop'));
});

// the function of WordPress has the check, one of the project with such a name does not
add_action('wp_ajax_checked_by_wordpress', static function (): void {
    save();
    wp_ajax_save_attachment();
});

function wp_ajax_save_shop(): void
{
    save();
}

add_action('wp_ajax_checked_by_name', static function (): void { // error: MissingNonceCheck
    wp_ajax_save_shop();
});

// the private method of this class runs, not the one of the child
class PrivateCheck
{
    public function saveWithCheck(): void
    {
        $this->verify();
        save();
    }

    public function saveWithLog(): void // error: MissingNonceCheck
    {
        $this->log();
        save();
    }

    private function verify(): void
    {
        verify();
    }

    private function log(): void {}
}

final class PrivateCheckChild extends PrivateCheck
{
    public function __construct()
    {
        add_action('wp_ajax_checked_in_private', [$this, 'saveWithCheck']);
        add_action('wp_ajax_checked_not_in_private', [$this, 'saveWithLog']);
        $this->verify();
        $this->log();
    }

    private function verify(): void {}

    private function log(): void
    {
        verify();
    }
}
