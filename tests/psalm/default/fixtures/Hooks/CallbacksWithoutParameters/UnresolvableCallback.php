<?php // Callbacks of an object returned by a method are accepted

// unresolvable callback
do_action( 'np_valid_unresolved_action' );

/** @param string $content The content. */
$result = apply_filters( 'np_valid_unresolved_filter', 'a' );

final class NpValidInstance {
	public static function instance(): self {
		return new self();
	}

	public function init() {} // error: MissingReturnType "::init"

	public function text(): string {
		return 'b';
	}
}

add_action( 'np_valid_unresolved_action', [ NpValidInstance::instance(), 'init' ] );
add_filter( 'np_valid_unresolved_filter', [ NpValidInstance::instance(), 'text' ] );
