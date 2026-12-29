<?php // A hook name with __CLASS__ declares a pattern

// hook name with a magic constant (global: the name of the class is in the hook name)
final class MagicClassConstant {
	public function run(): void {
		add_action( 'magic_class_MagicClassConstant', '__return_true', 10, 0 );
		do_action( 'magic_class_' . __CLASS__ );
		add_action( 'magic_clas_MagicClassConstant', '__return_true', 10, 0 ); // error: HookNotFound "magic_clas_MagicClassConstant"
		add_action( 'magic_literal_' . __CLASS__, '__return_true', 10, 0 );
		do_action( 'magic_literal_MagicClassConstant' );
	}
}
