<?php // A check of a parsed URL is as doubtful as a docblock, a wrong use of it is an error

namespace Overrides\ParsedUrlChecks;

// checks of the whole result
function host( string $url ): string {
	$parts = wp_parse_url( $url );
	if ( empty( $parts ) || ! is_array( $parts ) ) { // error: DocblockTypeContradiction "Docblock-defined type", RiskyTruthyFalsyComparison
		return '';
	}
	return $parts['host'] ?? '';
}

// check of a part
function host_if_set( string $url ): string {
	$parts = wp_parse_url( $url );
	return isset( $parts['host'] ) && is_string( $parts['host'] ) ? $parts['host'] : ''; // error: RedundantConditionGivenDocblockType, RedundantConditionGivenDocblockType
}

// cast of a part
function port_or_default( string $url ): int {
	$parts = wp_parse_url( $url );
	return isset( $parts['port'] ) ? (int) $parts['port'] : 80; // error: RedundantCastGivenDocblockType
}

// complete chain on a component
function port_of_component( string $url ): int {
	$port = wp_parse_url( $url, PHP_URL_PORT );
	if ( is_int( $port ) ) {
		return $port;
	} elseif ( $port === false ) {
		return -1;
	} elseif ( $port === null ) {
		return 0;
	}
}

// complete chain on a part
function port_of_parts( string $url ): int {
	$parts = wp_parse_url( $url );
	$port  = $parts['port'] ?? null;
	if ( is_int( $port ) ) {
		return $port;
	} elseif ( null === $port ) {
		return 0;
	}
}

// needless check of a component
function checked_host( string $url ): string {
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( ! $host || ! is_string( $host ) ) { // error: TypeDoesNotContainType, RiskyTruthyFalsyComparison
		return '';
	}
	return $host;
}

// the result is never null
function is_unparsed( string $url ): bool {
	$parts = wp_parse_url( $url );
	return null === $parts; // error: TypeDoesNotContainNull
}

// the port is no string
function port_length( string $url ): int {
	$parts = wp_parse_url( $url );
	if ( isset( $parts['port'] ) ) {
		return strlen( $parts['port'] ); // error: InvalidScalarArgument
	}
	return 0;
}

// unknown key
function hostname( string $url ): string {
	$parts = wp_parse_url( $url );
	return $parts['hostname'] ?? ''; // error: InvalidArrayOffset
}
