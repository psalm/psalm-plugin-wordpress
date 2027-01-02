<?php // The same filters as in a_filter.php

namespace Hooks\Order\OwnFunctions;

apply_filters( 'own_functions_title', 'a' );
apply_filters( 'own_functions_real', 'a' ); // error: HookNameCollision "Hook "own_functions_real" is also an action"
