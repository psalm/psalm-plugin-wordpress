<?php // Hook names in class constants of other files are known

namespace Hooks\Order\ClassConstants;

// hook names in class constants
final class Subscriber {
	private const LOADED = Declared::LOADED;

	public function register(): void {
		add_action( self::LOADED, function (): void {}, 10, 0 );
		add_action( Declared::SAVED, function (): void {}, 10, 0 );
	}
}
