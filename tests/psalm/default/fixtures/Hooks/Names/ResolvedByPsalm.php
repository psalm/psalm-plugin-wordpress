<?php // Hook names with magic constants are found, also before the invocation

namespace Hooks\Names\ResolvedByPsalm;

// subscription before the invocation of a name only Psalm resolves
add_action( 'x_' . __NAMESPACE__, function (): void {}, 10, 0 );
do_action( 'x_' . __NAMESPACE__ );

// hook name with a magic constant
final class Two_Factor {
	public function register(): void {
		add_action( 'two_factor_user_options_' . __CLASS__, array( $this, 'user_options' ) );
		do_action( 'two_factor_user_options_' . __CLASS__ );
	}

	public function user_options(): void {}
}
