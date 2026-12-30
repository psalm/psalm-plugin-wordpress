<?php // nothing is reported when a call can't be followed: it can have the check

namespace RequestHandlers\UnresolvedCalls;

function save(): void
{
    update_option('unresolved_shop', wp_unslash($_POST['value']));
}

interface Verifier
{
    public function verify(): void;
}

final class Magic
{
    /** @param list<mixed> $args */
    public function __call(string $name, array $args): void {}

    public function handle(): void
    {
        /** @psalm-suppress UndefinedMagicMethod */
        $this->verify();
        save();
    }
}

class Overridden
{
    public function __construct()
    {
        add_action('wp_ajax_unresolved_overridden', [$this, 'handle']);
        add_action('wp_ajax_unresolved_not_overridden', [$this, 'handleAlone']);
    }

    public function handle(): void
    {
        $this->verify();
        save();
    }

    public function handleAlone(): void // error: MissingNonceCheck, MissingCapabilityCheck
    {
        $this->log();
        save();
    }

    protected function verify(): void {}

    protected function log(): void {}
}

final class Overriding extends Overridden
{
    #[\Override]
    protected function verify(): void
    {
        check_ajax_referer('unresolved_shop');
    }
}

/** @param callable-string $function */
function subscribe(Verifier $verifier, string $function): void
{
    add_action('wp_ajax_unresolved_receiver', static function () use ($verifier): void {
        $verifier->verify();
        save();
    });
    add_action('wp_ajax_unresolved_function', static function () use ($function): void {
        $function();
        save();
    });
    add_action('wp_ajax_unresolved_call_user_func', static function () use ($function): void {
        call_user_func($function);
        save();
    });
    add_action('wp_ajax_unresolved_action', static function (): void {
        do_action('unresolved_before_save');
        save();
    });
    add_action('wp_ajax_unresolved_include', static function (): void {
        require __DIR__ . '/../../verify.php'; // error: MissingFile
        save();
    });
    add_action('wp_ajax_unresolved_magic', [new Magic(), 'handle']);
    // one of the callbacks is unknown
    add_action('wp_ajax_unresolved_callback', $function);
    add_action('wp_ajax_unresolved_callback', static function (): void {
        save();
    });
    add_action('wp_ajax_unresolved_filter', static function () use ($function): void {
        apply_filters('unresolved_value', $function);
        save();
    });
    add_action('wp_ajax_unresolved_include_below_abspath', static function (): void {
        require ABSPATH . 'wp-content/plugins/shop/verify.php';
        save();
    });
    // not a method of the class wpdb
    add_action('wp_ajax_unresolved_wpdb', static function (): void {
        global $wpdb;
        $wpdb->verify(); // error: UndefinedMethod
        save();
    });
}
