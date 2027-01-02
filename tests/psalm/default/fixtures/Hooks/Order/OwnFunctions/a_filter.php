<?php // A function of the project with the name of one of WordPress fires no hook

namespace Hooks\Order\OwnFunctions;

apply_filters( 'own_functions_title', 'a' );
apply_filters( 'own_functions_real', 'a' ); // error: HookNameCollision "Hook "own_functions_real" is also an action"
