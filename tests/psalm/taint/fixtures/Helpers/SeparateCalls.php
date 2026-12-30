<?php // The calls of a helper with wp_parse_str() and apply_filters() do not mix

namespace Helpers\SeparateCalls;

/**
 * @param array<array-key, mixed>|string $args
 * @param array<array-key, mixed> $defaults
 * @return array<array-key, mixed>
 */
function parse_args( $args, array $defaults, bool $filter = false ): array {
	if ( is_string( $args ) ) {
		$parsed = [];
		wp_parse_str( $args, $parsed );
	} else {
		$parsed = $args;
	}

	if ( $filter ) {
		/** @param array<array-key, mixed> $parsed */
		$parsed = apply_filters( 'helpers_separate_calls_args', $parsed );
	}

	return array_merge( $defaults, $parsed );
}

$input = parse_args( $_GET, [ 'title' => '' ] );
$fixed = parse_args( [ 'title' => 'Latest posts' ], [ 'title' => '' ] );

echo (string) $input['title']; // error: TaintedHtml, TaintedTextWithQuotes
echo (string) $fixed['title'];
