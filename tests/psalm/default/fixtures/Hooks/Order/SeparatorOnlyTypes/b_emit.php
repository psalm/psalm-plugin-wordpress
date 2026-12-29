<?php // The pattern of this hook matches every hook with a slash, in the whole suite

namespace Hooks\Order\SeparatorOnlyTypes;

function emit( string $group, string $event ): void {
	do_action( $group . '/' . $event );
}
