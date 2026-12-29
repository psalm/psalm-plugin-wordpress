<?php // The SQL sinks of wpdb keep the return types of wordpress-stubs

// psalm-tester: requires php-stubs/wordpress-stubs ^7.1

namespace Stubs\WpdbReadTypes;

use function Psalm\Testing\assertType;

$wpdb = new \wpdb( "", "", "", "" );
$var = $wpdb->get_var();
$col = $wpdb->get_col();
assertType( 'non-empty-string|null', $var );
assertType( 'list<non-empty-string|null>', $col );
