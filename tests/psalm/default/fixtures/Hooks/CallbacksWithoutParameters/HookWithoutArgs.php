<?php // A hook without args accepts callbacks without parameters, even without a declared return type

// hook without args, undeclared return types (global: string callbacks)
do_action( 'np_valid_init' );

function np_valid_init() {} // error: MissingReturnType "np_valid_init"

final class NpValidPlugin {
	public function init() {} // error: MissingReturnType "::init"

	public function hooks(): void {
		add_action( 'np_valid_init', 'np_valid_init' );
		add_action( 'np_valid_init', [ $this, 'init' ] );
		add_action( hook_name: 'np_valid_init', callback: [ $this, 'init' ] );
	}
}
