<?php // A site may define the constants first, so conditions on them are not known

namespace Includes\PathConstants;

use function Psalm\Testing\assertType;

final class Paths {
    public const CACHE = INCLUDES_DEFAULT . 'cache';
}

function conditions(): void {
    assertType( 'string', INCLUDES_DEFAULT );
    assertType( 'string', INCLUDES_PLUGIN_DIR . INCLUDES_DEFAULT );

    if ( INCLUDES_DEFAULT && '' !== INCLUDES_DEFAULT ) {
        echo 'enabled';
    }

    if ( INCLUDES_PLUGIN_DIR !== INCLUDES_DEFAULT ) {
        echo 'moved';
    }

    if ( Paths::CACHE !== INCLUDES_PLUGIN_DIR . 'cache' && strlen( INCLUDES_DEFAULT ) < 200 ) {
        echo 'cache';
    }

    if ( is_string( INCLUDES_DEFAULT ) ) { // error: RedundantCondition
        echo 'always';
    }
}
