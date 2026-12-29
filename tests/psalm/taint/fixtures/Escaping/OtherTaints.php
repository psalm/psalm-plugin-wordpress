<?php // Escaping and sanitizing functions remove only the taints they handle

namespace Escaping\OtherTaints;

/**
 * @var string $u
 */
$u = $_GET["u"];

// wp_kses_post() printed
echo wp_kses_post( $u );

// esc_url() keeps ssrf
echo file_get_contents( esc_url( $u ) ); // error: TaintedFile, TaintedSSRF

// sanitize_text_field() keeps quotes
echo sanitize_text_field( $u ); // error: TaintedTextWithQuotes

// esc_sql() keeps the other taints
/** @var string $escaped */
$escaped = esc_sql( $u );
echo $escaped; // error: TaintedHtml, TaintedTextWithQuotes
