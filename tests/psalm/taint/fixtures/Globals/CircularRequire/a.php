<?php // files that require each other do not crash the analysis

namespace Globals\CircularRequire;

require_once __DIR__ . '/b.php';

// its body is analyzed again for this class from here, and requires this file
final class Importer extends Loader {}

( new Importer() )->load( 'x' );
