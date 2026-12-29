<?php // The query may be unpacked together with its values, which stay safe

namespace Wpdb\UnpackedPrepare;

function find_names( \WP_REST_Request $r, \wpdb $wpdb ): void {
    $names = array_filter( (array) $r->get_param( 'names' ), 'is_string' );
    $sql = 'SELECT * FROM t WHERE name IN (' . implode( ',', array_fill( 0, count( $names ), '%s' ) ) . ')';
    $wpdb->get_results( $wpdb->prepare( ...[ $sql, ...$names ] ) );
    $wpdb->get_results( $wpdb->prepare( $sql, ...$names ) );
    $wpdb->get_results( $wpdb->prepare( $sql, $names ) );
    $wpdb->get_results( call_user_func_array( [ $wpdb, 'prepare' ], array_merge( [ $sql ], $names ) ) );
}
