<?php // esc_sql() and the methods that take data make SQL safe, wp_unslash() and esc_like() do not

namespace Wpdb\Sanitizers;

// quoted esc_sql()
function escaped( \wpdb $wpdb ): void {
    /** @var string $a */
    $a = $_GET["a"];
    $wpdb->query( "SELECT * FROM t WHERE a = '" . esc_sql( $a ) . "'" );
    /** @var list<string> $b */
    $b = $_GET["b"];
    $list = esc_sql( $b );
    $wpdb->query( "SELECT * FROM t WHERE a IN ('" . implode( "','", $list ) . "')" );
}

// wp_unslash() keeps the taint
function unslashed( \wpdb $wpdb ): void {
    /** @var string $a */
    $a = $_GET["a"];
    $wpdb->query( "SELECT * FROM t WHERE a = '" . wp_unslash( $a ) . "'" ); // error: TaintedSql
}

// esc_like() keeps the taint, prepare() and esc_sql() make its result safe
function like( \wpdb $wpdb ): void {
    /** @var string $a */
    $a = $_GET['a'];
    $wpdb->query( "SELECT * FROM t WHERE a LIKE '%" . $wpdb->esc_like( $a ) . "%'" ); // error: TaintedSql
    $wpdb->query( "SELECT * FROM t WHERE a LIKE '%" . esc_sql( $wpdb->esc_like( $a ) ) . "%'" );
    $wpdb->query( $wpdb->prepare( 'SELECT * FROM t WHERE a LIKE %s', '%' . $wpdb->esc_like( $a ) . '%' ) );
}

// insert(), update() and delete()
function data_methods( \wpdb $wpdb ): void {
    /** @var string $a */
    $a = $_GET['a'];
    $data = [ 'a' => $a ];
    $wpdb->insert( 't', $data );
    $wpdb->update( 't', $data, $data );
    $wpdb->delete( 't', $data );
}
