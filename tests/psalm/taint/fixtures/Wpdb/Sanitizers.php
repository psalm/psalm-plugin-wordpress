<?php // esc_sql() and the methods that take data make SQL safe, wp_unslash() does not

namespace Wpdb\Sanitizers;

// quoted esc_sql()
function escaped( \wpdb $wpdb ): void {
    /** @var string $a */
    $a = $_GET["a"];
    /** @var string $escaped */
    $escaped = esc_sql( $a );
    $wpdb->query( "SELECT * FROM t WHERE a = '" . $escaped . "'" );
    /** @var list<string> $list */
    $list = esc_sql( (array) $_GET["b"] );
    $wpdb->query( "SELECT * FROM t WHERE a IN ('" . implode( "','", $list ) . "')" );
}

// wp_unslash() keeps the taint
function unslashed( \wpdb $wpdb ): void {
    /** @var string $a */
    $a = $_GET["a"];
    $wpdb->query( "SELECT * FROM t WHERE a = '" . wp_unslash( $a ) . "'" ); // error: TaintedSql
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
