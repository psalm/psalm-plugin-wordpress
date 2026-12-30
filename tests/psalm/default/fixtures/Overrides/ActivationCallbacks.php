<?php // WordPress passes one argument to an activation callback, which a callback without parameters ignores

function activation_callback(): void {}

function activation_callback_network( bool $network_wide ): void {}

/** @psalm-suppress MissingReturnType */
function activation_callback_untyped() {}

function activation_callback_two( bool $network_wide, bool $more ): void {}

register_activation_hook( __FILE__, 'activation_callback' );
register_activation_hook( __FILE__, 'activation_callback_network' );
register_activation_hook( __FILE__, 'activation_callback_untyped' );
register_activation_hook( __FILE__, 'activation_callback_two' ); // error: InvalidArgument "Argument 2 of register_activation_hook"
register_deactivation_hook( __FILE__, 'activation_callback' );
register_deactivation_hook( __FILE__, 'activation_callback_untyped' );
register_deactivation_hook( __FILE__, 'activation_callback_two' ); // error: InvalidArgument "Argument 2 of register_deactivation_hook"
