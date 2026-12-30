<?php // Escaping and sanitizing functions keep the other taints of a value of any type

namespace Escaping\ValuesThatAreNoStrings;

/** @var string|null $nullable */
$nullable = $_GET['nullable'];
/** @var scalar $scalar */
$scalar = $_GET['scalar'];
/** @var array<string>|string $array */
$array = $_GET['array'];

echo esc_html( $nullable ), esc_attr( $scalar );
unlink( esc_html( $nullable ) ); // error: TaintedFile
unlink( esc_attr( $scalar ) ); // error: TaintedFile

echo sanitize_text_field( $nullable ); // error: TaintedTextWithQuotes
echo sanitize_text_field( $array ); // error: TaintedTextWithQuotes
echo sanitize_text_field( $_GET['raw'] ?? null ); // error: TaintedTextWithQuotes
