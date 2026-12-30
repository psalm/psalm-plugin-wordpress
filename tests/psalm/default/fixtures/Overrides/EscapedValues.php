<?php // Escaping functions cast a scalar or null, and sanitize_text_field() makes a string of an array

namespace Overrides\EscapedValues;

function escape( ?string $title, string|false $link, bool $is_open ): string {
	return esc_html( $title ) . esc_attr( $link ) . esc_textarea( $title ) . esc_js( $is_open );
}

function sanitize( ?string $title, array|string $value ): string {
	return sanitize_text_field( $_POST['title'] ?? '' ) . sanitize_text_field( $title ) . sanitize_text_field( $value );
}

function wrong( array $classes, \WP_Error $error ): string {
	return esc_attr( $classes ) // error: InvalidArgument "Argument 1 of esc_attr"
		. esc_html( $error ) // error: InvalidArgument "Argument 1 of esc_html"
		. sanitize_text_field( $error ); // error: InvalidArgument "Argument 1 of sanitize_text_field"
}
