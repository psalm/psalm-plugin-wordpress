<?php // A shortcode callback given as a function name is checked

// function name (global: string callback)
function shortcodes_function_name_callback( array $atts, ?string $content, string $tag ): string { return (string) $atts["x"]; }
add_shortcode( "function_name", "shortcodes_function_name_callback" ); // error: TaintedHtml, TaintedTextWithQuotes
