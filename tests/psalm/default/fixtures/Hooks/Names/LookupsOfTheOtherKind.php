<?php // has_filter(), remove_filter() and doing_filter() work for actions too: a dynamic action is no typo of a filter

namespace Hooks\Names\LookupsOfTheOtherKind;

// save_post_{$post->post_type} of the core is an action
apply_filters( 'save_post_lookups', 1 );
has_filter( 'save_post_lookup' );
remove_filter( 'save_post_lookup', '__return_true' );
doing_filter( 'save_post_lookup' );
did_filter( 'save_post_lookup' ); // error: HookNotFound "Did you mean "save_post_lookups"?"
has_filter( 'save_psot_lookups' ); // error: HookNotFound "Did you mean "save_post_lookups"?"
add_filter( 'save_post_lokups', '__return_true' ); // error: HookNotFound "Did you mean "save_post_lookups"?"
