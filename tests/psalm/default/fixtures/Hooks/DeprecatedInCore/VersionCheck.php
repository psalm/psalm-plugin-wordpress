<?php // A file that checks for the version of the deprecation uses the old hook on purpose

namespace Hooks\DeprecatedInCore\VersionCheck;

if ( version_compare( get_bloginfo( 'version' ), '5.8', '<' ) ) {
	add_filter( 'block_categories', fn (array $categories): array => $categories );
}
