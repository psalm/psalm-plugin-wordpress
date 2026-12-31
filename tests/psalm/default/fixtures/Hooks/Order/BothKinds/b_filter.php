<?php // The filter of a_counters.php

namespace Hooks\Order\BothKinds;

apply_filters( 'order_both_kinds', 'a' ); // error: HookNameCollision "Hook "order_both_kinds" is also an action"
