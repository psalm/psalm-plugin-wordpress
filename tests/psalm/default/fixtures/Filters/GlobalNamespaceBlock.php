<?php // Docblock class names of a global namespace block ignore the imports of the namespace before it

// add_filter in a global namespace block after a named one
namespace Filters\GlobalNamespaceBlock {
	use Filters\GlobalNamespaceBlock\Catalog\Product as GlobalNamespaceBlockItem;

	function noop(): void {}
}

namespace {
	final class GlobalNamespaceBlockItem {}

	/**
	 * @param GlobalNamespaceBlockItem $item The item.
	 */
	$result = apply_filters( 'global_namespace_block_item', new GlobalNamespaceBlockItem() );

	add_filter( 'global_namespace_block_item', function ( GlobalNamespaceBlockItem $item ) {
		return $item;
	} );
}
