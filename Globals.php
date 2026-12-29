<?php

namespace PsalmWordPress;

final class Globals
{
    // What WordPress has set by `init` is not nullable. `$post`, `$wp_filesystem` and `$wp_roles` are left out: their
    // usual use includes both a null guard and a direct read.
    /**
     * @var array<string, string>
     */
    public const TYPES = [
        '$current_user' => 'WP_User',
        '$pagenow' => 'string',
        '$table_prefix' => 'string',
        '$wp' => 'WP',
        '$wp_db_version' => 'int',
        '$wp_embed' => 'WP_Embed',
        '$wp_filter' => 'array<string, WP_Hook>',
        '$wp_locale' => 'WP_Locale',
        '$wp_locale_switcher' => 'WP_Locale_Switcher',
        '$wp_query' => 'WP_Query',
        '$wp_rewrite' => 'WP_Rewrite',
        '$wp_textdomain_registry' => 'WP_Textdomain_Registry',
        '$wp_the_query' => 'WP_Query',
        '$wp_version' => 'string',
        '$wp_widget_factory' => 'WP_Widget_Factory',
        '$wpdb' => 'wpdb',
    ];
}
