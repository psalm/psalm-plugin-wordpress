<?php // An include of a literal path after a constant or plugin_dir_path( __FILE__ ) is accepted, other unknown files are not

namespace Includes\CoreFiles;

define( 'INCLUDES_CORE_FILES_DIR', plugin_dir_path( __FILE__ ) );

final class Loader {
    public const DIR = \WP_PLUGIN_DIR . '/shop';

    public function load(): void {
        require_once self::DIR . '/includes/functions.php';
    }
}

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
    require_once WP_PLUGIN_DIR . 'bbpress/bbpress.php';
    include_once( \WPMU_PLUGIN_DIR . "/shared/class-api.client.php" );
    require WP_CONTENT_DIR . '/themes/shop/functions.php';
    require_once ABSPATH . 'wp-content/plugins/other/other.php';
}

function project_files(): void {
    require_once INCLUDES_CORE_FILES_DIR . 'includes/functions.php';
    require_once INCLUDES_CORE_FILES_DIR . '/includes/functions.php';
    require_once plugin_dir_path( __FILE__ ) . 'includes/functions.php';
    require_once \plugin_dir_path(__FILE__) . 'includes/functions.php';
    require_once INCLUDES_CORE_FILES_DIR . './templates/order details.php';
}

function undefined_constants(): void {
    require_once wp_plugin_dir . '/bbpress/bbpress.php'; // error: UndefinedConstant
    require_once SHOP_DIR . '/shop.php'; // error: UndefinedConstant
}

function other_files( string $file ): void {
    require_once ABSPATH . 'wp-admin/custom/php'; // error: UnresolvableInclude
    require_once ABSPATH . 'wp-admin/../secret.php'; // error: UnresolvableInclude
    require_once ABSPATH . WPINC . '/' . $file . '.php'; // error: UnresolvableInclude
    require_once ABSPATH . "wp-admin/includes/$file.php"; // error: UnresolvableInclude
    require_once INCLUDES_CORE_FILES_DIR . $file . '/functions.php'; // error: UnresolvableInclude
    require_once INCLUDES_CORE_FILES_DIR . "includes/$file.php"; // error: UnresolvableInclude
    require_once INCLUDES_CORE_FILES_DIR . '../secret.php'; // error: UnresolvableInclude
    require_once plugin_dir_path( __FILE__ ) . '../secret.php'; // error: UnresolvableInclude
    require_once INCLUDES_CORE_FILES_DIR // error: UnresolvableInclude
        . 'includes/../secret.php';
    require_once plugin_dir_path( $file ) . 'includes/functions.php'; // error: UnresolvableInclude
    require_once plugin_dir_url( __FILE__ ) . 'includes/functions.php'; // error: UnresolvableInclude
    require_once INCLUDES_CORE_FILES_DIR; // error: UnresolvableInclude
    require_once $file; // error: UnresolvableInclude
}
