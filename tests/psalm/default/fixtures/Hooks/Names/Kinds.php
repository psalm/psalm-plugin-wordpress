<?php // A declaration without arguments sets the kind of a hook only if nothing else does

// a deprecation marker has no kind
_deprecated_hook( 'kinds_old', '1.0' );
do_action_deprecated( 'kinds_old', [], '1.0' );

/** @psalm-suppress DeprecatedHook */
add_action( 'kinds_old', function (): void {} );

// an action with the name of a filter
/** @psalm-suppress MixedAssignment */
$result = apply_filters( 'kinds_both', 1 ); // error: HookNameCollision "Hook "kinds_both" is also an action"
do_action( 'kinds_both' ); // error: HookNameCollision "Hook "kinds_both" is also a filter"
add_filter( 'kinds_both', fn( int $value ): int => $value );
