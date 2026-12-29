<?php // Functions of the overrides return precise types

namespace Overrides\ReturnTypes;

use function Psalm\Testing\assertType;

// wp_parse_url(): the component selects the type
function parse( string $url ): void {
	$all = wp_parse_url( $url );
	$all_by_component = wp_parse_url( $url, -1 );
	$host = wp_parse_url( $url, PHP_URL_HOST );
	$port = wp_parse_url( $url, PHP_URL_PORT );
	assertType( 'array{scheme?: string, user?: string, pass?: string, host?: string, path?: string, query?: string, fragment?: string, port?: int}|false', $all );
	assertType( 'array{scheme?: string, user?: string, pass?: string, host?: string, path?: string, query?: string, fragment?: string, port?: int}|false', $all_by_component );
	assertType( 'false|null|string', $host );
	assertType( 'false|int|null', $port );
}

// the keys of the upload directory
$uploads = wp_get_upload_dir();
assertType( 'array{path: string, url: string, subdir: string, basedir: string, baseurl: string, error: false|string}', $uploads );

// the keys of a settings error
$errors = get_settings_errors( 'shop' );
assertType( 'array<int|string, array{setting: string, code: string, message: string, type: string}>', $errors );

// null means all settings
function all_errors( ?string $setting = null ): array {
	return get_settings_errors( $setting );
}

// is_wp_error() narrows in both branches
function title( string|\WP_Error $title ): string {
	if ( is_wp_error( $title ) ) {
		return $title->get_error_message();
	}
	return $title;
}

// the result of is_wp_error() is a bool
function is_failed( mixed $result ): bool {
	return is_wp_error( $result );
}

// the parameter has the name of WordPress
function is_failed_by_name( mixed $result ): bool {
	return is_wp_error( thing: $result );
}

// a needless check that the value is no error, as docblocks often do not name the error
function text( string $value ): string {
	if ( ! is_wp_error( $value ) ) {
		return $value;
	}
	return '';
}

// a needless check for an error
function code( string $value ): string {
	if ( is_wp_error( $value ) ) { // error: TypeDoesNotContainType "Cannot resolve types for $value - string does not contain WP_Error"
		return 'error';
	}
	return $value;
}
