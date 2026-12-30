<?php // Scripts and styles take a file time as the version, and '', false or null for no dependencies

namespace Overrides\ScriptArguments;

function assets( string $handle, string $url, string $file ): void {
	wp_enqueue_script( $handle, $url, [], filemtime( $file ), [ 'strategy' => 'defer' ] );
	wp_register_script( $handle, $url, [], filemtime( $file ) );
	wp_enqueue_style( $handle, $url, [], filemtime( $file ) );
	wp_register_style( $handle, $url, [], filemtime( $file ) );

	wp_enqueue_script( $handle, $url, '' );
	wp_enqueue_script( $handle, $url, false );
	wp_enqueue_script( $handle, $url, null );
	wp_register_script( $handle, $url, '' );
	wp_register_script( $handle, $url, false );
	wp_register_script( $handle, $url, null );
	wp_enqueue_style( $handle, $url, '' );
	wp_enqueue_style( $handle, $url, false );
	wp_enqueue_style( $handle, $url, null );
	wp_register_style( $handle, $url, '' );
	wp_register_style( $handle, $url, false );
	wp_register_style( $handle, $url, null );
}

// WordPress ignores a dependency that is not in an array
function wrong( string $url ): void {
	wp_enqueue_script( 'shop', $url, 'jquery' ); // error: InvalidArgument "Argument 3 of wp_enqueue_script"
	wp_register_script( 'shop', $url, 'jquery' ); // error: InvalidArgument "Argument 3 of wp_register_script"
	wp_enqueue_style( 'shop', $url, 'theme' ); // error: InvalidArgument "Argument 3 of wp_enqueue_style"
	wp_register_style( 'shop', $url, 'theme' ); // error: InvalidArgument "Argument 3 of wp_register_style"
	wp_enqueue_script( 'shop', $url, [], [ '1.0' ] ); // error: InvalidArgument "Argument 4 of wp_enqueue_script"
	wp_enqueue_script( 'shop', $url, [], '1.0', [ 'strategy' => 'later' ] ); // error: InvalidArgument "Argument 5 of wp_enqueue_script"
	wp_enqueue_script( 'shop', $url, [], '1.0', 'all' ); // error: InvalidScalarArgument "Argument 5 of wp_enqueue_script"
}
