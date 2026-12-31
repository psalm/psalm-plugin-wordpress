<?php // The content of a shortcode is HTML already, but is not safe to include

namespace Shortcodes\Content;

// printed content
add_shortcode( "printed_content", fn( array $atts, ?string $content ): string => "<b>" . (string) $content . "</b>" );

// included content
add_shortcode( "included_content", function ( array $atts, ?string $content ): string {
    include (string) $content; // error: TaintedInclude, UnresolvableInclude
    return "";
} );

// included content of a callback that requires a string
add_shortcode( "included_string_content", function ( array $atts, string $content ): string {
    include $content; // error: TaintedInclude, UnresolvableInclude
    return "";
} );
