<?php // An include of a literal path in the WordPress installation is known, any other unknown file is reported

namespace Includes\CoreFiles;

function core_files(): void {
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once( ABSPATH . '/wp-admin/includes/plugin.php' );
    include \ABSPATH . "wp-includes/class.wp-styles.php";
    require_once ABSPATH . WPINC . '/class-phpass.php';
    require \ABSPATH . \WPINC . '/PHPMailer/PHPMailer.php';
}

function content_files(): void {
    require ABSPATH . 'wp-admin/includes/file.PHP';
    require_once WP_PLUGIN_DIR . '/bbpress/bbpress.php';
    include_once( \WPMU_PLUGIN_DIR . "/shared/class-api.client.php" );
    require WP_CONTENT_DIR . '/themes/shop/functions.php';
    require_once ABSPATH . 'wp-content/plugins/other/other.php';
}

function other_files( string $file ): void {
    require_once ABSPATH . 'wp-admin/custom/php'; // error: UnresolvableInclude
    require_once ABSPATH . 'wp-admin/../secret.php'; // error: UnresolvableInclude
    require_once ABSPATH . WPINC . '/' . $file . '.php'; // error: UnresolvableInclude
    require_once ABSPATH . "wp-admin/includes/$file.php"; // error: UnresolvableInclude
    require_once wp_plugin_dir . '/bbpress/bbpress.php'; // error: UndefinedConstant, UnresolvableInclude
    require_once WP_PLUGIN_DIR . 'bbpress/bbpress.php'; // error: UnresolvableInclude
    require_once WP_PLUGIN_DIR . '/../secret.php'; // error: UnresolvableInclude
    require_once WP_PLUGIN_DIR . "/$file/plugin.php"; // error: UnresolvableInclude
    require_once WP_PLUGIN_DIR . '/' . $file; // error: UnresolvableInclude
    require_once SHOP_DIR . '/shop.php'; // error: UndefinedConstant, UnresolvableInclude
    require_once $file; // error: UnresolvableInclude
}
