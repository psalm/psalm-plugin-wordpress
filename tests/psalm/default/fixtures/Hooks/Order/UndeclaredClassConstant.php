<?php // A hook name in a class constant that nothing declares is reported

namespace Hooks\Order\UndeclaredClassConstant;

// undeclared hook name in a class constant
final class Typo {
	private const HOOK = 'order_nobody_declares';

	public function register(): void {
		add_action( self::HOOK, function (): void {}, 10, 0 ); // error: HookNotFound "order_nobody_declares"
	}
}
