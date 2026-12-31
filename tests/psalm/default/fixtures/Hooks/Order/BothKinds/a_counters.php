<?php // The files analyzed later fire the hook as an action and as a filter

namespace Hooks\Order\BothKinds;

did_action( 'order_both_kinds' );
did_filter( 'order_both_kinds' );
did_filter( 'order_both_kinds_action' ); // error: HookNotFound "Hook "order_both_kinds_action" is an action not a filter"
