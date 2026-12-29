<?php // The result of wp_upload_bits() has a URL when there is no error

namespace Overrides\UploadBits;

function save( string $text ): string {
	$upload = wp_upload_bits( 'note.txt', null, $text );
	if ( $upload['error'] !== false ) {
		return $upload['error'];
	}
	return $upload['url'];
}
