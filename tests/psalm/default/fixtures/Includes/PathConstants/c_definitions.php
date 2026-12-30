<?php // The value of each constant is a path, or is not known

namespace Includes\PathConstants {
    use const Includes\PathConstants\FILTERED as INCLUDES_WITH_SLASH;

    const DIR = __DIR__, NAME_OF_TWO = __DIR__ . '/files';
    const UNKNOWN_IN_OTHER_FILE = __DIR__;

    if ( PHP_VERSION_ID >= 80300 ) {
        define( 'Includes\PathConstants\TWO_VALUES', __DIR__ );
        define( 'Includes\PathConstants\UNKNOWN_IN_ONE', dirname( __FILE__ ) );
    } else {
        define( 'Includes\PathConstants\TWO_VALUES', __DIR__ . '/../other' );
        define( value: get_option( 'includes_path_constants' ), constant_name: 'Includes\PathConstants\UNKNOWN_IN_ONE' );
    }

    define( 'Includes\PathConstants\FILTERED', apply_filters( 'includes_path_constants', __DIR__ ) );
    define( 'Includes\PathConstants\ON_FILTERED', dirname( FILTERED ) ); // error: MixedArgument
    define( 'Includes\PathConstants\TYPED_BY_AUTHOR', /** @var string */ dirname( __FILE__ ) );
    define( 'Includes\PathConstants\TYPED_IN_NAMED_ARGUMENT', value: /** @var mixed */ plugin_dir_path( __FILE__ ) );
    define( 'Includes\PathConstants\ON_IMPORTED', INCLUDES_WITH_SLASH . '/files' ); // error: MixedOperand
    define( 'Includes\PathConstants\UNPACKED', dirname( __FILE__, ...[ 2 ] ) );

    if ( ! defined( 'Includes\PathConstants\LITERAL' ) ) {
        define( 'Includes\PathConstants\LITERAL', '/srv/plugin' );
    }
}

namespace {
    define( 'INCLUDES_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
    define( 'INCLUDES_DIRNAME', dirname( __FILE__ ) );
    const INCLUDES_CONST = __DIR__;
    define( 'INCLUDES_WITH_SLASH', trailingslashit( dirname( __DIR__, 2 ) . '/Includes/PathConstants' ) );
    define( 'INCLUDES_WITHOUT_SLASH', untrailingslashit( plugin_dir_path( __FILE__ ) ) );
    define( 'INCLUDES_MAIN_FILE', __FILE__ );
    define( 'INCLUDES_LOADED_FILE', plugin_dir_path( INCLUDES_MAIN_FILE ) . 'e_loaded.php' );
    define( 'NAME_OF_TWO', __DIR__ );

    if ( ! defined( 'INCLUDES_DEFAULT' ) ) {
        define( 'INCLUDES_DEFAULT', plugin_dir_path( __FILE__ ) );
    }

    if ( PHP_VERSION_ID >= 80300 ) {
        define( 'INCLUDES_SAME_TWICE', dirname( __FILE__ ) );
    } else {
        define( 'INCLUDES_SAME_TWICE', __DIR__ . '/../PathConstants' );
    }

    function includes_define_in_function(): void {
        define( 'INCLUDES_IN_FUNCTION', dirname( __FILE__ ) );
    }

    if ( ! defined( 'WP_PLUGIN_DIR' ) ) {
        define( 'WP_PLUGIN_DIR', __DIR__ );
    }
}
