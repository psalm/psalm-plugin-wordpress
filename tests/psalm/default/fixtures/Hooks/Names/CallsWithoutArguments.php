<?php // Hook calls without arguments do not crash the analysis

namespace Hooks\Names\CallsWithoutArguments;

// calls without arguments
do_action(); // error: TooFewArguments "expecting hook_name"
add_action(); // error: TooFewArguments "expecting callback", TooFewArguments "expecting hook_name"
add_filter(); // error: TooFewArguments "expecting callback", TooFewArguments "expecting hook_name"
_deprecated_hook(); // error: TooFewArguments "expecting hook", TooFewArguments "expecting version"
wp_schedule_event(); // error: TooFewArguments "expecting hook", TooFewArguments "expecting recurrence", TooFewArguments "expecting timestamp"
wp_schedule_single_event( 1 ); // error: TooFewArguments "expecting hook"
// last: without a value its templated return type is never, and the code after it is not analyzed
apply_filters(); // error: TooFewArguments "expecting hook_name", TooFewArguments "expecting value"
