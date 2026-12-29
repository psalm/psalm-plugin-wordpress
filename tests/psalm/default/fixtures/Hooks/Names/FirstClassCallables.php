<?php // First-class callables of the hook functions do not crash the analysis

namespace Hooks\Names\FirstClassCallables;

// first-class callables
$a = apply_filters(...);
$b = do_action(...);
$c = add_action(...);
$d = add_filter(...);
$e = did_action(...);
$f = _deprecated_hook(...);
$g = wp_schedule_event(...);
$h = wp_schedule_single_event(...);
