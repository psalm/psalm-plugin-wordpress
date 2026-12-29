<?php // An undocumented filter returns the type of its value

namespace Hooks\Arguments\FilteredValue;

use function Psalm\Testing\assertType;

/** @param non-empty-string $value */
function filtered( bool $flag, string $value, string $hook ): void {
	assertType( 'non-empty-string', apply_filters( $flag ? 'a' : 'b', $value ) );
	assertType( '42', apply_filters( $flag ? 'a' : 'b', ...[ 42 ] ) );
	assertType( 'non-empty-string', apply_filters( $hook, $value ) );
}

/** @return non-empty-string */
function key_name( bool $flag, int $id ): string {
	return apply_filters( $flag ? 'a' : 'b', 'post_' . $id );
}
