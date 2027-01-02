<?php // wpdb::prepare() with too few values is reported

namespace Wpdb\PlaceholderMismatch;

final class Events {
	public const QUERY = 'a = %d AND b = %d';
}

function separate_values( \wpdb $wpdb, int $id ): void {
	$wpdb->query( $wpdb->prepare( 'UPDATE shop SET a = %d WHERE b = %s', 1 ) ); // error: PlaceholderMismatch "The query has 2 placeholders, but 1 value is passed, so WordPress does not run it"
	$wpdb->query( $wpdb->prepare( 'UPDATE shop SET a = %d WHERE b = %s', 1, 'x' ) );
	// too many values are not reported
	$wpdb->prepare( 'a = %d', $id, $id );
}

function one_array( \wpdb $wpdb ): void {
	$wpdb->prepare( 'a = %d AND b = %s', [ 1 ] ); // error: PlaceholderMismatch "has 2 placeholders, but 1 value is passed"
	$wpdb->prepare( 'a = %d AND b = %s', [ 1, 'x' ] );
	$wpdb->prepare( 'a = %d', [ 1, 2 ] ); // error: PlaceholderMismatch "The query has 1 placeholder, but 2 values are passed, so WordPress does not run it"
	$wpdb->prepare( 'a = %d', [ 1 ] );
	// an array next to another value is a value
	$wpdb->prepare( 'a = %d AND b = %d AND c = %d', [ 1, 2, 3 ], 4 ); // error: PlaceholderMismatch "has 3 placeholders, but 2 values are passed"
	$wpdb->prepare( 'a = %d AND b = %d', [ 1, 2, 3 ], 4 );
}

function formats( \wpdb $wpdb ): void {
	$wpdb->prepare( "a = %05d AND b = %.2f AND c = %i AND d = %F AND e = %'#5s", 1, 2, 'x', 3 ); // error: PlaceholderMismatch "has 5 placeholders, but 4 values are passed"
	$wpdb->prepare( "a = %05d AND b = %.2f AND c = %i AND d = %F AND e = %'#5s", 1, 2, 'x', 3, 'y' );
	// "%%" is a literal percent sign, and WordPress does not count "%f" after it
	$wpdb->prepare( 'a LIKE "%%s" AND b = %%%f AND c = %d', 1 );
	$wpdb->prepare( 'a = %f AND c = %d', 1 ); // error: PlaceholderMismatch
	// WordPress removes the quotes around "%s"
	$wpdb->prepare( "a = '%s' AND b = \"%s\"", 'x' ); // error: PlaceholderMismatch "has 2 placeholders"
	$wpdb->prepare( "a = '%s' AND b = \"%s\"", 'x', 'y' );
}

function numbered( \wpdb $wpdb, string $name ): void {
	$wpdb->prepare( 'a = %1$s OR b = %1$s', $name );
	$wpdb->prepare( 'a = %2$s OR b = %2$s', $name ); // error: PlaceholderMismatch
}

function no_values( \wpdb $wpdb ): void {
	$wpdb->prepare( "a LIKE '%foo%'" ); // error: PlaceholderMismatch "The query has 1 placeholder, but no value is passed, so WordPress does not run it (write a literal % as %%)"
	$wpdb->prepare( "a LIKE '%%foo%%'" );
}

function unknown_parts( \wpdb $wpdb, string $table, string $name ): void {
	$wpdb->prepare( "SELECT * FROM {$wpdb->posts} WHERE a = %d AND b = %d", 1 ); // error: PlaceholderMismatch "has at least 2 placeholders"
	$wpdb->prepare( "SELECT * FROM {$wpdb->posts} WHERE a = %d", 1 );
	$wpdb->prepare( 'SELECT * FROM ' . $table . ' WHERE a = %d AND b = %d', 1 ); // error: PlaceholderMismatch
	// the name can end with "%", which escapes the next one
	$wpdb->prepare( "a LIKE '%%{$name}%' AND b = %d AND c = %d", 1 );
	// only one placeholder is known, so an array of two can be right
	$wpdb->prepare( "a = %d AND b = '{$name}'", [ 1, 2 ] );
	// an empty $name makes "%'%05d" with the padding "%", which is not the 5th value
	$wpdb->prepare( "a = %1\$s AND b = '%{$name}'%05d'", 1 );
}

/** @param list<int> $ids */
function unknown_values( \wpdb $wpdb, mixed $value, array $ids, ?int $id ): void {
	$wpdb->prepare( 'a = %d AND b = %d', $id ); // error: PlaceholderMismatch
	$wpdb->prepare( 'a = %d AND b = %d', $value ); // error: MixedArgument
	$wpdb->prepare( 'a = %d AND b = %d', $ids );
	$wpdb->prepare( 'a = %d AND b = %d', ...$ids );
	$wpdb->prepare( 'a = %d AND b = %d', [ ...$ids ] );
	$in = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );
	$wpdb->prepare( "a IN ($in) AND b = %d", $ids );
	$wpdb->prepare( query: 'a = %d' );
	$wpdb->prepare( ... );
}

/** @param string $value */
function unreliable_types( \wpdb $wpdb, $value, int $uid ): void {
	// get_the_author_meta() is documented to return a string, but gives an array for "roles"
	$wpdb->prepare( 'a = %s AND b = %s', get_the_author_meta( 'roles', $uid ) );
	$roles = get_the_author_meta( 'roles', $uid );
	$wpdb->prepare( 'a = %s AND b = %s', $roles );
	$wpdb->prepare( 'a = %d AND b = %d', $value );
	$wpdb->prepare( 'a = %d AND b = %d', (int) $value ); // error: PlaceholderMismatch
}

// what Psalm has inferred in a closure can be outdated when it runs
function changed_before_the_call( \wpdb $wpdb ): void {
	$args = null;
	$query = new \stdClass();
	$query->sql = 'a = %d AND b = %d';
	$extra = null;
	$run = static function () use ( $wpdb, $query, &$args, &$extra ): void {
		$wpdb->prepare( 'a = %d AND b = %d', $args );
		$wpdb->prepare( $query->sql, 7 );
		$wpdb->prepare( 'a = %d' . (string) $extra, [ 0, 42 ] );
	};
	$args = [ 1, 2 ];
	$query->sql = 'a = %d';
	$extra = ' AND b = %d';
	$run();
}

function queries_of_other_expressions( \wpdb $wpdb, bool $flag ): void {
	$wpdb->prepare( Events::QUERY, 1 ); // error: PlaceholderMismatch
	$wpdb->prepare( Events::QUERY, 1, 2 );
	$sql = $flag ? 'a = %d AND b = %d' : 'c = %d AND d = %d';
	$wpdb->prepare( $sql, 1 );
}

class Overridable {
	public const QUERY = 'a = %d AND b = %d';

	// a child class can replace the constant
	public function find( \wpdb $wpdb ): void {
		$wpdb->prepare( static::QUERY, 1 ); // error: MixedArgument
	}
}

final class Child extends Overridable {}
