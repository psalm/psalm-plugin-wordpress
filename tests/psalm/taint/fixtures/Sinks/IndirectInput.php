<?php // User input that Psalm may mix with other values

namespace Sinks\IndirectInput;

/** @psalm-taint-specialize */
final class Request {
    public string $url = '';
}

function get( string $url ): void {
    wp_remote_get( $url );
}

function decode( string $data ): void {
    unserialize( $data ); // error: TaintedUnserialize
}

/** @var string $input */
$input = $_GET['input'];

maybe_unserialize( $input ); // error: TaintedUnserialize

get( $input );
decode( $input );

$request = new Request();
$request->url = $input; // error: InaccessibleProperty
wp_redirect( $request->url );

wp_redirect( $_SERVER['REQUEST_URI'] ?? '' );

// ways to call a function that hide the argument
wp_redirect( ...[ $input, 301 ] );
$redirect = wp_redirect( ... );
$redirect( $input );
