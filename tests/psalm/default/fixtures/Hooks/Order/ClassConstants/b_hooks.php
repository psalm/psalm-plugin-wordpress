<?php // The class that declares the hooks of a_subscriber.php

namespace Hooks\Order\ClassConstants;

final class Declared {
	public const LOADED = 'order_const_loaded';
	public const SAVED = 'order_const_saved';

	public function load(): void {
		do_action( self::LOADED );
	}
}
