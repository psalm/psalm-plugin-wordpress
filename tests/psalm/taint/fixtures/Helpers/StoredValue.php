<?php // A helper that stores the value of one call returns it in another one

namespace Helpers\StoredValue;

function setting( string $name, ?string $value = null ): string {
	if ( $value !== null ) {
		update_option( $name, $value );

		return $value;
	}

	return (string) get_option( $name );
}

/** @var string $banner */
$banner = $_GET['banner'];
setting( 'banner', $banner );

echo setting( 'banner' ); // error: TaintedHtml, TaintedTextWithQuotes
