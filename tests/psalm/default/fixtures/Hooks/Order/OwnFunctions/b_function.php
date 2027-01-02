<?php // The function and its call, between the filters

namespace Hooks\Order\OwnFunctions;

function do_action( string $name ): void {
	\do_action( 'own_functions_real' ); // error: HookNameCollision "Hook "own_functions_real" is also a filter"
	echo $name;
}

do_action( 'own_functions_title' );
