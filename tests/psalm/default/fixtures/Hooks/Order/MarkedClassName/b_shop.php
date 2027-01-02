<?php

namespace Hooks\Order\MarkedClassName;

final class Shop {
	public static function ran(): bool {
		return did_action( __CLASS__ ) > 0;
	}
}
