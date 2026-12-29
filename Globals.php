<?php

namespace PsalmWordPress;

final class Globals
{
    // What WordPress has set by `init` is not nullable. Left out are globals whose type depends on the setup, such as
    // `$blog_id` or `$wp_object_cache`, or that are lazily created, and those whose usual use includes both a null
    // guard and a direct read (`$post`, `$wp_filesystem`), because either type reports correct code.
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
        '$wp_roles' => 'WP_Roles',
        '$wp_textdomain_registry' => 'WP_Textdomain_Registry',
        '$wp_the_query' => 'WP_Query',
        '$wp_version' => 'string',
        '$wp_widget_factory' => 'WP_Widget_Factory',
        '$wpdb' => 'wpdb',
    ];
}
