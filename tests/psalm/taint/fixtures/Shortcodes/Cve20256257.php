<?php // CVE-2025-6257: a shortcode attribute extracted and printed is reported, the escaped one is not

namespace Shortcodes\Cve20256257;

// CVE-2025-6257
// the PossiblyInvalidArgument on add_shortcode() is a known false positive, not a wish
final class EuroFxRef {
    public function __construct() {
        add_shortcode( 'currency', array( $this, 'currency_shortcode' ) ); // error: PossiblyInvalidArgument, TaintedHtml, TaintedTextWithQuotes
    }
    public function currency_shortcode( $atts ): string { // error: MissingParamType
        extract( shortcode_atts( array( 'append' => '&nbsp;*' ), $atts, 'currency' ) ); // error: MixedArgument
        return sprintf( '<span class="eurofxref-append-string">%s</span>', $append ); // error: MixedArgument
    }
}

// CVE-2025-6257 fixed
final class EuroFxRefFixed {
    public function __construct() {
        add_shortcode( 'currency', array( $this, 'currency_shortcode' ) ); // error: PossiblyInvalidArgument
    }
    public function currency_shortcode( $atts ): string { // error: MissingParamType
        extract( shortcode_atts( array( 'append' => '&nbsp;*' ), $atts, 'currency' ) ); // error: MixedArgument
        $append = esc_html( $append ); // error: MixedArgument
        return sprintf( '<span class="eurofxref-append-string">%s</span>', $append );
    }
}
