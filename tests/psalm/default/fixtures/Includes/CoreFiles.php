<?php // An include of a WordPress core file by ABSPATH is known, any other unknown file is reported

namespace Includes\CoreFiles;

function core_files(): void {
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once( ABSPATH . '/wp-admin/includes/plugin.php' );
    include \ABSPATH . "wp-includes/class.wp-styles.php";
    require_once ABSPATH . WPINC . '/class-phpass.php';
    require \ABSPATH . \WPINC . '/PHPMailer/PHPMailer.php';
}

function other_files( string $file ): void {
    require_once ABSPATH . 'wp-content/plugins/other/other.php'; // error: UnresolvableInclude
    require_once ABSPATH . 'wp-admin/custom/php'; // error: UnresolvableInclude
    require_once ABSPATH . 'wp-admin/../secret.php'; // error: UnresolvableInclude
    require_once ABSPATH . WPINC . '/' . $file . '.php'; // error: UnresolvableInclude
    require_once ABSPATH . "wp-admin/includes/$file.php"; // error: UnresolvableInclude
    require_once WP_PLUGIN_DIR . '/wp-admin/includes/file.php'; // error: UnresolvableInclude
    require_once $file; // error: UnresolvableInclude
}
