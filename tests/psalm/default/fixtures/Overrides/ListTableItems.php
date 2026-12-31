<?php // A child of WP_List_Table may name the type of its items

namespace Overrides\ListTableItems;

final class Arrays extends \WP_List_Table {
	/**
	 * @param array $item
	 * @param string $column_name
	 */
	#[\Override]
	protected function column_default( $item, $column_name ): string {
		return $column_name . count( $item );
	}

	/** @param array $item */
	#[\Override]
	protected function column_cb( $item ): string {
		return (string) count( $item );
	}
}

final class Posts extends \WP_List_Table {
	/**
	 * @param \WP_Post $item
	 * @param string $column_name
	 */
	#[\Override]
	protected function column_default( $item, $column_name ): string {
		return $column_name . $item->post_title;
	}

	/** @param \WP_Post $item */
	#[\Override]
	protected function column_cb( $item ): string {
		return $item->post_title;
	}
}

final class Untyped extends \WP_List_Table {
	/** @return mixed */
	#[\Override]
	protected function column_default( $item, $column_name ) {
		return parent::column_default( $item, $column_name );
	}

	/** @return mixed */
	#[\Override]
	protected function column_cb( $item ) {
		return parent::column_cb( $item );
	}
}

// without a docblock type, a child keeps the array|object of WordPress
final class UntypedTypeSwitch extends \WP_List_Table {
	#[\Override]
	protected function column_default( $item, $column_name ): string {
		switch ( gettype( $item ) ) {
			case 'array':
				return $column_name;
			case 'object':
				return '';
		}
	}
}

final class UntypedObjectCheck extends \WP_List_Table {
	#[\Override]
	protected function column_default( $item, $column_name ): string {
		return is_object( $item ) || count( $item ) === 0 ? '' : $column_name;
	}
}

// below a table that documents nothing, a child may name the type too
class Undocumented extends \WP_List_Table {
	/** @return mixed */
	#[\Override]
	protected function column_cb( $item ) {
		return parent::column_cb( $item );
	}
}

final class BelowUndocumented extends Undocumented {
	/** @param array $item */
	#[\Override]
	protected function column_cb( $item ): string {
		return (string) count( $item );
	}
}

// a native type on $item is a fatal error in PHP
final class NativeItem extends \WP_List_Table {
	#[\Override]
	protected function column_default( array $item, $column_name ): string { // error: MoreSpecificImplementedParamType "Argument 1 of"
		return $column_name;
	}

	#[\Override]
	protected function column_cb( array $item ): string { // error: MoreSpecificImplementedParamType "Argument 1 of"
		return '';
	}
}

final class WrongColumnName extends \WP_List_Table {
	/**
	 * @param array $item
	 * @param int $column_name
	 */
	#[\Override]
	protected function column_default( $item, $column_name ): string { // error: ImplementedParamTypeMismatch "Argument 2 of"
		return (string) ( $column_name + count( $item ) );
	}
}
