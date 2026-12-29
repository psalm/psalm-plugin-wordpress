<?php // A parameter with a declared integer type cannot change a query

namespace Wpdb\IntegerParams;

/** @param \WP_REST_Request<array{id: int, name: string}> $r */
function find( \WP_REST_Request $r, \wpdb $wpdb ): void {
    $wpdb->get_row( 'SELECT * FROM t WHERE id=' . ( $r->get_param( 'id' ) ?? 0 ) );
    $wpdb->get_row( 'SELECT * FROM t WHERE name=' . ( $r->get_param( 'name' ) ?? '' ) ); // error: TaintedSql
    $wpdb->get_row( 'SELECT * FROM t WHERE name=' . $r->get_params()['name'] ); // error: TaintedSql
}

/** @param \WP_REST_Request<array{id: int}> $r */
function find_id( \WP_REST_Request $r, \wpdb $wpdb ): void {
    $wpdb->get_row( 'SELECT * FROM t WHERE id=' . $r->get_params()['id'] );
}
