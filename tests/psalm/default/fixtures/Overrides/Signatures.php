<?php // Signatures of the stubs that the plugin overrides accept real calls

namespace Overrides\Signatures;

// WP_CLI::add_command with an object and an array synopsis
final class Foo_Command {}

\WP_CLI::add_command( 'foo', new Foo_Command(), [
	'synopsis' => [ [ 'type' => 'positional', 'name' => 'id' ] ],
] );

// home_url with a scheme of its own
$url = home_url( '', 'login' );
