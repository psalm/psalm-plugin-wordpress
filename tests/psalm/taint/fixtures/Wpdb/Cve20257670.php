<?php // CVE-2025-7670: a request parameter in a concatenated query is reported, a prepared one is not

namespace Wpdb\Cve20257670;

// CVE-2025-7670
function archive( \WP_REST_Request $r, \wpdb $wpdb ): void {
    $cats = (string) $r->get_param( 'cats' );
    $wpdb->get_results( "SELECT ID FROM $wpdb->posts WHERE ID IN (" . $cats . ")" ); // error: TaintedSql
}

// CVE-2025-7670 prepared
function archive_prepared( \WP_REST_Request $r, \wpdb $wpdb ): void {
    $cats = (string) $r->get_param( 'cats' );
    $wpdb->get_results( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE ID IN (%s)", $cats ) );
}
