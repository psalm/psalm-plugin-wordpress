<?php // A trait of a WP_List_Table may name the type of its items

namespace Overrides\ListTableItemsInTraits;

trait PostColumns {
	/**
	 * @param \WP_Post $item
	 * @param string $column_name
	 */
	protected function column_default( $item, $column_name ): string {
		return $column_name . $item->post_title;
	}

	/** @param \WP_Post $item */
	protected function column_cb( $item ): string { // error: ImplementedParamTypeMismatch "as defined by Overrides\ListTableItemsInTraits\ArrayColumns::column_cb"
		return $item->post_title;
	}
}

final class PostColumnsTable extends \WP_List_Table {
	use PostColumns;
}

// the list table above does not hide the conflict with this parent
class ArrayColumns {
	/** @param array $item */
	protected function column_cb( $item ): string {
		return (string) count( $item );
	}
}

final class NoTable extends ArrayColumns {
	use PostColumns;
}

trait NativeColumns {
	protected function column_cb( array $item ): string { // error: MoreSpecificImplementedParamType "Argument 1 of"
		return '';
	}
}

final class NativeColumnsTable extends \WP_List_Table {
	use NativeColumns;
}

trait PostRender {
	/** @param \WP_Post $item */
	protected function render( $item ): string {
		return $item->post_title;
	}
}

class RenamedColumnTable extends \WP_List_Table {
	use PostRender { render as column_cb; }
}

final class BelowRenamedColumnTable extends RenamedColumnTable {
	/** @param array $item */
	#[\Override]
	protected function column_cb( $item ): string {
		return (string) count( $item );
	}
}
