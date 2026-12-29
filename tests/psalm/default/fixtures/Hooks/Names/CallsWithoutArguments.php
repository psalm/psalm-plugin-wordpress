<?php // Hook calls without arguments do not crash the analysis

namespace Hooks\Names\CallsWithoutArguments;

// calls without arguments
apply_filters(); // error: TooFewArguments "expecting hook_name", TooFewArguments "expecting value"
do_action();
add_action();
add_filter();
_deprecated_hook();
wp_schedule_event();
wp_schedule_single_event( 1 );
