<?php // The result of wpdb::prepare() can be compared with null, but does not have to be

namespace Wpdb\PrepareReturnsNull;

// null for a wrong number of placeholders
function run( \wpdb $wpdb, string $template, int ...$ids ): void {
	$sql = $wpdb->prepare( $template, $ids );
	if ( $sql === null ) {
		return;
	}
	$wpdb->query( $sql );
}

// without a check
function where( \wpdb $wpdb, int $id ): string {
	$where = [ $wpdb->prepare( 'a = %d', $id ) ];
	return implode( ' AND ', $where );
}
