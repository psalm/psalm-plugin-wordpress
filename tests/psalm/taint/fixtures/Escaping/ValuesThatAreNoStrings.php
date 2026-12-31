<?php // Escaping and sanitizing functions keep the other taints of a value of any type

namespace Escaping\ValuesThatAreNoStrings;

/** @var string|null $nullable */
$nullable = $_GET['nullable'];
/** @var scalar $scalar */
$scalar = $_GET['scalar'];
/** @var array<string>|string $array */
$array = $_GET['array'];

echo esc_html( $nullable ), esc_attr( $scalar ), esc_textarea( $nullable ), esc_js( $scalar );
unlink( esc_html( $nullable ) ); // error: TaintedFile
unlink( esc_attr( $scalar ) ); // error: TaintedFile
unlink( esc_textarea( $nullable ) ); // error: TaintedFile
unlink( esc_js( $scalar ) ); // error: TaintedFile

echo sanitize_text_field( $nullable ); // error: TaintedTextWithQuotes
echo sanitize_text_field( $array ); // error: TaintedTextWithQuotes
echo sanitize_text_field( $_GET['raw'] ?? null ); // error: TaintedTextWithQuotes
header( sanitize_text_field( $array ) );

// esc_sql() makes a scalar and an array of scalars safe for SQL only
function escape_for_sql( \wpdb $wpdb ): void {
	/** @var scalar $value */
	$value = $_GET['value'];
	/** @var array<scalar> $values */
	$values = $_GET['values'];
	$wpdb->query( "SELECT * FROM t WHERE a = '" . esc_sql( $value ) . "'" );
	$wpdb->query( "SELECT * FROM t WHERE a IN ('" . implode( "','", esc_sql( $values ) ) . "')" );
	echo esc_sql( $value ); // error: TaintedHtml, TaintedTextWithQuotes
	echo implode( ',', esc_sql( $values ) ); // error: TaintedHtml, TaintedTextWithQuotes
}

// wp_kses() with elements without attributes makes HTML safe only
/** @var string $markup */
$markup = $_GET['markup'];
echo wp_kses( $markup, [ 'br' => true ] );
unlink( wp_kses( $markup, [ 'br' => true ] ) ); // error: TaintedFile
