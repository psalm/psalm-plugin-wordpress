<?php // Without a shortcode name nothing filters the attributes, so their names are those of the defaults

namespace Shortcodes\SupportedNames;

add_shortcode( 'names', function ( array $atts ): string {
    $sizes = shortcode_atts( [ 'small' => '', 'wide' => '' ], $atts );
    return implode( ' ', array_keys( array_filter( $sizes ) ) );
} );

add_shortcode( 'values', fn( array $atts ): string => (string) shortcode_atts( [ 'small' => '' ], $atts )['small'] ); // error: TaintedHtml, TaintedTextWithQuotes

add_shortcode( 'filtered', fn( array $atts ): string => (string) shortcode_atts( [ 'small' => '' ], $atts, 'filtered' )['small'] ); // error: TaintedHtml, TaintedTextWithQuotes
