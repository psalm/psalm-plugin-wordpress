<?php // the rows of wpdb::get_results() need no null check, but one is allowed

namespace Wpdb\IteratedResults;

function each_mode( \wpdb $wpdb, string $sql ): void {
    foreach ( $wpdb->get_results( $sql ) as $row ) {
        echo $row::class;
    }
    foreach ( $wpdb->get_results( $sql, OBJECT_K ) as $row ) {
        echo $row::class;
    }
    foreach ( $wpdb->get_results( $sql, ARRAY_A ) as $row ) {
        echo count( $row );
    }
    foreach ( $wpdb->get_results( $sql, ARRAY_N ) as $row ) {
        echo count( $row );
    }
}

function checked( \wpdb $wpdb, string $sql ): int {
    $objects = $wpdb->get_results( "SELECT * FROM $wpdb->posts" );
    $arrays = $wpdb->get_results( $sql, ARRAY_A );

    return ( $objects === null ? 0 : count( $objects ) ) + ( $arrays === null ? 0 : count( $arrays ) );
}

// a query that is not empty never gives null in this mode, so a loose check is not ambiguous
function loosely_checked( \wpdb $wpdb ): bool {
    $rows = $wpdb->get_results( "SELECT * FROM $wpdb->posts", ARRAY_A );

    return ! $rows;
}

// get_row() is null when no row matches
function row( \wpdb $wpdb, string $sql ): int {
    return count( $wpdb->get_row( $sql, ARRAY_A ) ); // error: PossiblyNullArgument
}
