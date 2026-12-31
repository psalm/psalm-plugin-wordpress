<?php // WordPress deprecated the filter "tagsperpage", but this project has an action of that name

namespace Hooks\DeprecatedInCore\OtherKind;

if ( ! did_action( 'tagsperpage' ) && ! has_filter( 'tagsperpage' ) ) {
	do_action( 'tagsperpage', 'x' );
}

add_action( 'tagsperpage', function ( string $name ): void {} );
