<?php // callbacks that need no check, each next to one that does

namespace RequestHandlers\NoCheckNeeded;

// public on purpose: the callback, or the hook, is for visitors too
add_action('wp_ajax_unneeded_vote', __NAMESPACE__ . '\vote');
add_action('wp_ajax_nopriv_unneeded_vote', '__return_null');
foreach (['', 'nopriv_'] as $prefix) {
    add_action("wp_ajax_{$prefix}unneeded_vote_in_loop", __NAMESPACE__ . '\vote');
}

foreach (['up', 'down'] as $direction) {
    add_action("wp_ajax_nopriv_unneeded_vote_{$direction}", '__return_null');
}

add_action('wp_ajax_unneeded_vote_up', static function (): void {
    vote();
});

add_action('wp_ajax_unneeded_vote_again', __NAMESPACE__ . '\vote_again');
add_action('admin_post_nopriv', __NAMESPACE__ . '\vote_again');
add_action('wp_ajax_unneeded_inside', static function (): void { // error: MissingNonceCheck, MissingCapabilityCheck
    vote();
});

function vote(): void
{
    update_post_meta(1, 'votes', absint($_POST['vote']));
}

function vote_again(): void
{
    vote();
}

// WordPress has a callback with the check for its own hook
add_action('wp_ajax_query-themes', static function (): void {
    vote();
});

// no requests: WordPress and this file fire them, after a check of their own
add_action('wp_ajax_crop_image_pre_save', static function (): void {
    vote();
});
add_action('wp_ajax_unneeded_saved', static function (): void {
    vote();
});
do_action('wp_ajax_unneeded_saved');

// a query that reads
add_action('wp_ajax_unneeded_search', static function (): void {
    global $wpdb;
    $wpdb->query("SELECT 1 FROM {$wpdb->posts}");
    wp_send_json(get_option('unneeded_shop'));
});

// a getter that stores its result reads too
function get_report(): string
{
    $report = (string) get_option('unneeded_report');
    if ($report === '') {
        $report = home_url();
        store_report($report);
    }

    return $report;
}

function store_report(string $report): void
{
    update_option('unneeded_report', $report);
}

add_action('wp_ajax_unneeded_report', static function (): void {
    wp_send_json(get_report());
});
add_action('wp_ajax_unneeded_report_stored', static function (): void { // error: MissingNonceCheck, MissingCapabilityCheck
    get_report();
    store_report('');
});

// the callback itself can be the getter, and add_option() changes no value
add_action('wp_ajax_unneeded_get_rates', static function (): void {
    store_report(home_url());
});
add_action('wp_ajax_unneeded_defaults', static function (): void {
    add_option('unneeded_report', wp_unslash($_POST['value']));
});

function load_rates(): void
{
    store_report(home_url());
}

add_action('wp_ajax_unneeded_rates', __NAMESPACE__ . '\load_rates');

// another site can only dismiss a notice, but hide more than that
add_action('wp_ajax_unneeded_dismiss', static function (): void {
    update_option('unneeded_dismissed', wp_unslash($_POST['id']));
});
add_action('wp_ajax_unneeded_hide_product', static function (): void { // error: MissingNonceCheck, MissingCapabilityCheck
    update_option('unneeded_hidden', wp_unslash($_POST['id']));
});

// a fixed value is a flag
add_action('wp_ajax_unneeded_later', static function (): void {
    update_option('unneeded_rate_at', time() + 7 * DAY_IN_SECONDS);
    update_user_meta(get_current_user_id(), 'unneeded_rated', 'later');
    delete_option('unneeded_rate_now');
});
add_action('wp_ajax_unneeded_color', static function (): void { // error: MissingNonceCheck
    update_user_meta(get_current_user_id(), 'unneeded_color', wp_unslash($_POST['color']));
});

/** @psalm-suppress MissingNonceCheck, MissingCapabilityCheck */
function suppressed(): void
{
    vote();
}

add_action('wp_ajax_unneeded_suppressed', __NAMESPACE__ . '\suppressed');
