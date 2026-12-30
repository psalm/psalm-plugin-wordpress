<?php // The result of wp_json_encode() is used like the one of json_encode()

namespace Overrides\JsonEncode;

function send( array $data ): int {
	wp_remote_post( 'https://example.org', [ 'body' => wp_json_encode( $data ) ] );

	return strlen( wp_json_encode( $data ) );
}

// a check is not redundant
function encode( array $data ): string {
	$json = wp_json_encode( $data );

	return false === $json ? '' : $json;
}

wp_json_encode( [], 0, 0 ); // error: InvalidArgument "Argument 3 of wp_json_encode"
