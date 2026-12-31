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

/** @var string $url */
$url = $_GET['url'];
$request = new Request();
$request->url = $url; // error: InaccessibleProperty
wp_redirect( $request->url );

wp_redirect( $_SERVER['REQUEST_URI'] ?? '' );

wp_redirect( status: 301, location: $url ); // error: TaintedRedirect

// ways to call a function that hide the argument
wp_redirect( ...[ $url, 301 ] );
$redirect = wp_redirect( ... );
$redirect( $url );
