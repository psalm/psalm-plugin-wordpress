<?php // The result of wp_upload_bits() has a URL when there is no error

namespace Overrides\UploadBits;

// a strict check of the error
function save( string $text ): string {
	$upload = wp_upload_bits( 'note.txt', null, $text );
	if ( $upload['error'] !== false ) {
		return $upload['error'];
	}
	return $upload['url'];
}

// a loose check of the error
function save_loose( string $text ): string {
	$upload = wp_upload_bits( 'note.txt', null, $text );
	if ( ! empty( $upload['error'] ) ) {
		return '';
	}
	return $upload['url'];
}

// the keys are not always set
function save_url( string $text ): string {
	$upload = wp_upload_bits( 'note.txt', null, $text );
	return isset( $upload['url'] ) ? $upload['url'] : '';
}
