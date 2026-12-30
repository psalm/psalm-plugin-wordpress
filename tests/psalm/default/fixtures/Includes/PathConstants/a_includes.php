<?php // An include through a constant of the project with a path is followed

namespace Includes\PathConstants;

use function Psalm\Testing\assertType;

function each_definition(): void {
    require_once INCLUDES_PLUGIN_DIR . 'e_loaded.php';
    require_once INCLUDES_DIRNAME . '/e_loaded.php';
    require_once \INCLUDES_CONST . '/e_loaded.php';
    require_once INCLUDES_WITH_SLASH . 'e_loaded.php';
    require_once INCLUDES_WITHOUT_SLASH . '/e_loaded.php';
    require_once INCLUDES_DERIVED . 'PathConstants/e_loaded.php';
    require_once INCLUDES_DEFAULT . 'e_loaded.php';
    require_once INCLUDES_IN_FUNCTION . '/e_loaded.php';
    require_once INCLUDES_SAME_TWICE . '/e_loaded.php';
    require_once dirname( INCLUDES_MAIN_FILE ) . '/e_loaded.php';
    require_once INCLUDES_LOADED_FILE;
    require_once \Includes\PathConstants\DIR . '/e_loaded.php';
}

function code_of_the_file( bool $other ): string {
    require $other ? INCLUDES_DIRNAME . '/e_loaded.php' : INCLUDES_PLUGIN_DIR . 'e_loaded.php';
    assertType( "'loaded'", $loaded );

    return \includes_loaded_function();
}

function missing_file(): void {
    require INCLUDES_PLUGIN_DIR . 'missing.php'; // error: MissingFile "/PathConstants/missing.php to include"
    if ( file_exists( INCLUDES_DIRNAME . '/other.php' ) ) {
        require INCLUDES_DIRNAME . '/missing.php'; // error: MissingFile "/PathConstants/missing.php to include"
    }
}

function checked_file(): void {
    if ( file_exists( INCLUDES_PLUGIN_DIR . 'missing.php' ) ) {
        require INCLUDES_PLUGIN_DIR . 'missing.php';
    }

    if ( ! is_file( INCLUDES_DIRNAME . '/missing.php' ) ) {
        return;
    }

    require INCLUDES_PLUGIN_DIR . 'missing.php';
}

function unknown_path( string $name ): void {
    require INCLUDES_CONST . '/' . $name . '.php'; // error: UnresolvableInclude
    // Psalm looks for a global constant only, so the name needs its namespace
    require DIR . '/e_loaded.php'; // error: UnresolvableInclude
    require NAME_OF_TWO . '/e_loaded.php'; // error: UnresolvableInclude
    require \Includes\PathConstants\TWO_VALUES . '/e_loaded.php'; // error: UnresolvableInclude
    require \Includes\PathConstants\UNKNOWN_IN_ONE . '/e_loaded.php'; // error: UnresolvableInclude, MixedOperand
    require \Includes\PathConstants\UNKNOWN_IN_OTHER_FILE . '/e_loaded.php'; // error: UnresolvableInclude
    require \Includes\PathConstants\ON_FILTERED . '/e_loaded.php'; // error: UnresolvableInclude, MixedOperand
    require \Includes\PathConstants\TYPED_BY_AUTHOR . '/e_loaded.php'; // error: UnresolvableInclude, MixedOperand
    require \Includes\PathConstants\TYPED_IN_NAMED_ARGUMENT . '/e_loaded.php'; // error: UnresolvableInclude, MixedOperand
    require \Includes\PathConstants\ON_IMPORTED . '/e_loaded.php'; // error: UnresolvableInclude
    require \Includes\PathConstants\UNPACKED . '/e_loaded.php'; // error: UnresolvableInclude, MixedOperand
    require \Includes\PathConstants\LITERAL . '/e_loaded.php'; // error: UnresolvableInclude
}

// the project defines this one too, but WordPress knows where it is
function constant_of_wordpress(): void {
    require WP_PLUGIN_DIR . '/missing.php';
    require WP_PLUGIN_DIR . 'missing.php'; // error: UnresolvableInclude
}
