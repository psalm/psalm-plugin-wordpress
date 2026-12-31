<?php // add_shortcode() accepts callbacks that require up to three parameters

use function Psalm\Testing\assertType;

function shortcodes_params_one( array $atts ): string {
    return (string) count( $atts );
}

function shortcodes_params_four( array $atts, ?string $content, string $tag, int $more ): string {
    return (string) count( [ $atts, $content, $tag, $more ] );
}

/**
 * @param array  $atts
 * @param string $content
 */
function shortcodes_params_string_content( $atts, $content ): string {
    return $content . count( $atts );
}

/**
 * @param array  $atts
 * @param string $content
 * @param string $tag
 */
function shortcodes_params_string_content_and_tag( $atts, $content, $tag ): string {
    return $content . $tag . count( $atts );
}

function shortcodes_params_int_content( array $atts, int $content ): string {
    return (string) ( count( $atts ) + $content );
}

function shortcodes_params_wrong( int $atts ): string {
    return (string) $atts;
}

final class ShortcodesCallbackParameters {
    public function register(): void {
        add_shortcode( 'none', array( $this, 'none' ) );
        add_shortcode( 'one', array( $this, 'one' ) );
        add_shortcode( 'static', array( self::class, 'one' ) );
        add_shortcode( 'two', array( $this, 'two' ) );
        add_shortcode( 'three', array( $this, 'three' ) );
        add_shortcode( 'optional', array( $this, 'optional' ) );
        add_shortcode( 'four', array( $this, 'four' ) ); // error: InvalidScalarArgument "Argument 2 of add_shortcode"
        // WordPress always passes a string as the content
        add_shortcode( 'string_two', array( $this, 'string_two' ) );
        add_shortcode( 'string_three', array( $this, 'string_three' ) );
        add_shortcode( 'int_content', array( $this, 'int_content' ) ); // error: InvalidScalarArgument "Argument 2 of add_shortcode"
    }

    public function string_two( array $atts, string $content ): string {
        return $content . count( $atts );
    }

    public function string_three( array $atts, string $content, string $tag ): string {
        return $content . $tag . count( $atts );
    }

    public function int_content( array $atts, int $content ): string {
        return (string) ( count( $atts ) + $content );
    }

    public function none(): string {
        return '';
    }

    public static function one( array $atts ): string {
        return (string) count( $atts );
    }

    public function two( array $atts, ?string $content ): string {
        return (string) count( [ $atts, $content ] );
    }

    public function three( array $atts, ?string $content, string $tag ): string {
        return (string) count( [ $atts, $content, $tag ] );
    }

    public function optional( array $atts, ?string $content = null, string $tag = '', int $more = 0 ): string {
        return (string) count( [ $atts, $content, $tag, $more ] );
    }

    public function four( array $atts, ?string $content, string $tag, int $more ): string {
        return (string) count( [ $atts, $content, $tag, $more ] );
    }
}

add_shortcode( 'one', 'shortcodes_params_one' );
add_shortcode( 'string_content', 'shortcodes_params_string_content' );
add_shortcode( 'string_content_and_tag', 'shortcodes_params_string_content_and_tag' );
add_shortcode( 'int_content', 'shortcodes_params_int_content' ); // error: InvalidScalarArgument "Argument 2 of add_shortcode"
add_shortcode( 'four', 'shortcodes_params_four' ); // error: InvalidArgument "Argument 2 of add_shortcode"
add_shortcode( 'wrong', 'shortcodes_params_wrong' ); // error: InvalidArgument "Argument 2 of add_shortcode"

// a closure without types gets them from add_shortcode()
add_shortcode( 'closure', fn( $atts ): string => (string) count( $atts ) );
add_shortcode( 'closure_three', fn( $atts, $content, $tag ): string => (string) ( count( $atts ) + strlen( $content ?? $tag ) ) );

// an untyped closure gets the documented type of the content
add_shortcode( 'untyped', function ( $atts, $content ): string {
    assertType( 'null|string', $content );

    return '';
} );
