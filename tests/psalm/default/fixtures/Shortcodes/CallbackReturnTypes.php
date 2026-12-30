<?php // add_shortcode() accepts every return type that WordPress can add to the content

namespace Shortcodes\CallbackReturnTypes;

add_shortcode( 'buffer', function (): string|false {
	ob_start();

	return ob_get_clean();
} );
add_shortcode( 'null', static fn( array $atts ): ?string => $atts === [] ? null : '' );
add_shortcode( 'count', static fn(): int => 1 );
add_shortcode( 'off', '__return_false' );

add_shortcode( 'array', static fn(): array => [] ); // error: InvalidArgument "Argument 2 of add_shortcode"
add_shortcode( 'object', static fn(): \stdClass => new \stdClass() ); // error: InvalidArgument "Argument 2 of add_shortcode"
