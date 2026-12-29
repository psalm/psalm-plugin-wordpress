<?php // A hook name with __CLASS__ says nothing about the arguments of the hooks its pattern matches

namespace Hooks\Names\MagicClassPrefix;

final class Module {
	public function boot(): void {
		do_action( __CLASS__ . '_magic_ready' );
	}
}

$hook = 'shop_magic_ready';
do_action( $hook, 5, 6 );
add_action( 'shop_magic_ready', function ( int $id, int $time ): void {}, 10, 2 );
