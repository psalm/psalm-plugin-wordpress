<?php // The return value of each form of shortcode callback is printed HTML

namespace Shortcodes\Callbacks;

// static method
final class Foo {
    public static function f( array $atts, ?string $content, string $tag ): string { return (string) $atts["x"]; }
}
add_shortcode( "static_method", [ Foo::class, "f" ] ); // error: TaintedHtml, TaintedTextWithQuotes

// closure
add_shortcode( "closure", fn( array $atts ): string => $atts["x"] ); // error: TaintedHtml, TaintedTextWithQuotes

// shortcode_atts() without extract()
add_shortcode( "atts", fn( array $atts ): string => (string) shortcode_atts( [ "x" => "" ], $atts )["x"] ); // error: TaintedHtml, TaintedTextWithQuotes

// unresolvable callback
/** @param callable(array<array-key, string>, null|string, string): string $c */
function register( callable $c, array $args ): void {
    add_shortcode( "unresolved", $c );
    add_shortcode( ...$args ); // error: MixedArgument "Argument 1 of add_shortcode", MixedArgument "Argument 2 of add_shortcode"
}
add_shortcode( "missing", "not_a_function" ); // error: UndefinedFunction "not_a_function"
