<?php // A filter with a parameter accepts callbacks without one

// hook with a param (global: string callbacks)
/** @param string $content The content. */
$result = apply_filters( 'np_valid_content', 'a' );

function np_valid_text(): string {
	return 'b';
}

function np_valid_upper( string $content ): string {
	return strtoupper( $content );
}

final class NpValidText {
	public static function text(): string {
		return 'b';
	}
}

add_filter( 'np_valid_content', 'np_valid_text' );
add_filter( 'np_valid_content', 'NpValidText::text' );
add_filter( 'np_valid_content', [ NpValidText::class, 'text' ] );
add_filter( 'np_valid_content', '__return_empty_string' );
add_filter( 'np_valid_content', 'np_valid_upper' );
