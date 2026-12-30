<?php // A constant can build on one of a file that comes later, and define() can take comments

define( 'INCLUDES_DERIVED', dirname( INCLUDES_MAIN_FILE, 2 ) . '/' );

function includes_path_constants( string $dir ): void {
    define /* another value */ ( 'Includes\PathConstants\UNKNOWN_IN_OTHER_FILE', $dir );
}
