<?php // The actions of a_counters.php

namespace Hooks\Order\BothKinds;

do_action( 'order_both_kinds', 1 ); // error: HookNameCollision "Hook "order_both_kinds" is also a filter"
do_action( 'order_both_kinds_action', 1 );
