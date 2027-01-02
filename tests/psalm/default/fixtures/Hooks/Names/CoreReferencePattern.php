<?php // The core fires requests-{$hook} with do_action_ref_array(): it is an action, and the event sets the arguments

namespace Hooks\Names\CoreReferencePattern;

add_action( 'requests-requests.before_request', function ( string $url, array $headers, array $data, string $type, array $options ): void {}, 10, 5 );
// the hook exists, but a dynamic name of an action does not say which filter callbacks fit
add_filter( 'requests-requests.before_request', static fn( string $url ): string => $url );
did_filter( 'requests-requests.before_request' ); // error: HookNotFound "Hook "requests-requests.before_request" not found"

function listen( string $event ): void {
	add_action( "requests-{$event}", static function (): void {}, 10, 0 );
	add_action( 'requests-' . $event, static function ( string $url, array $headers ): void {}, 10, 2 );
	add_filter( "requests-{$event}", static fn( int $value ): int => $value );
}
