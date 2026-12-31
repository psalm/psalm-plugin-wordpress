<?php // The plural functions cast the count to an int, so they take the float of round() and a number of the database

namespace Overrides\PluralCount;

function duration( int $seconds ): void {
	$minutes = round( $seconds / 60 );
	_n( '%s minute', '%s minutes', $minutes );
	_nx( '%s minute', '%s minutes', $minutes, 'duration' );
	translate_nooped_plural( [ 'singular' => '%s minute', 'plural' => '%s minutes', 'context' => null, 'domain' => null ], $minutes );
}

/** @param numeric-string $comments as WP_Post::$comment_count since the stubs of WordPress 7 */
function comments( string $comments ): void {
	_n( '%s comment', '%s comments', $comments );
}

_n( '%s minute', '%s minutes', 'many' ); // error: InvalidArgument "Argument 3 of _n"
_nx( '%s minute', '%s minutes', 'many', 'duration' ); // error: InvalidArgument "Argument 3 of _nx"
translate_nooped_plural( [ 'singular' => '%s minute', 'plural' => '%s minutes', 'context' => null, 'domain' => null ], 'many' ); // error: InvalidArgument "Argument 2 of translate_nooped_plural"
