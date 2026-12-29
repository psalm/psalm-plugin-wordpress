<?php // The core fires requests-{$hook} with do_action_ref_array(): it is an action, and the event sets the arguments

namespace Hooks\Names\CoreReferencePattern;

add_action( 'requests-requests.before_request', function ( string $url, array $headers, array $data, string $type, array $options ): void {}, 10, 5 );
add_filter( 'requests-requests.before_request', static fn( string $url ): string => $url ); // error: HookNotFound "not found"

function listen( string $event ): void {
	add_action( "requests-{$event}", static function (): void {}, 10, 0 );
	add_action( 'requests-' . $event, static function ( string $url, array $headers ): void {}, 10, 2 );
	add_filter( "requests-{$event}", static fn( int $value ): int => $value ); // error: HookNotFound "not found"
}
