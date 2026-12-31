<?php // A check of a global that has a type is as doubtful as a docblock

namespace Globals\DefensiveChecks;

// isset() of $wpdb
function isset_wpdb(): void {
	global $wpdb;
	if ( isset( $wpdb ) ) { // error: RedundantConditionGivenDocblockType "Docblock-defined type wpdb for $wpdb is never null"
		return;
	}
}

// instanceof of $wpdb
function instanceof_wpdb(): void {
	global $wpdb;
	if ( $wpdb instanceof \wpdb ) { // error: RedundantConditionGivenDocblockType "Docblock-defined type wpdb for $wpdb is always wpdb"
		return;
	}
}

// negated $wpdb
function missing_wpdb(): void {
	global $wpdb;
	if ( ! $wpdb ) { // error: DocblockTypeContradiction "Docblock-defined type wpdb for $wpdb is never falsy"
		return;
	}
}

// a hook of $wp_filter
function has_init(): bool {
	global $wp_filter;
	if ( $wp_filter['init'] instanceof \WP_Hook ) { // error: RedundantConditionGivenDocblockType "Docblock-defined type WP_Hook for $wp_filter['init'] is always WP_Hook"
		return true;
	}
	return false;
}

// $wp_version
function has_version(): bool {
	global $wp_version;
	return is_string( $wp_version ); // error: RedundantConditionGivenDocblockType "Docblock-defined type string for $wp_version is always string"
}

// unknown method on $wpdb
function misspelled_method(): void {
	global $wpdb;
	$wpdb->querry( 'SELECT 1' ); // error: UndefinedMethod "wpdb::querry"
}

// $wpdb at file scope
if ( ! $wpdb ) { // error: DocblockTypeContradiction "Docblock-defined type wpdb for $wpdb is never falsy"
	return;
}

// a value that the file assigned itself is sure
$table_prefix = 'wp_';
global $table_prefix;
if ( is_int( $table_prefix ) ) { // error: TypeDoesNotContainType "for $table_prefix is never int"
	return;
}
