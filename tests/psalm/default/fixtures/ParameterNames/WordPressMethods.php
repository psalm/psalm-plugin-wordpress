<?php // A method can name its parameters differently than the WordPress method it overrides

namespace ParameterNames\WordPressMethods;

// the names of WordPress before 5.9
abstract class Shop_Menu extends \Walker_Nav_Menu {
	#[\Override]
	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ): void {
		$output .= '<li>';
	}
}

abstract class Shop_Skin extends \WP_Upgrader_Skin {
	#[\Override]
	public function feedback( $string, ...$args ): void {}
}

abstract class Order_Table extends \WP_List_Table {
	#[\Override]
	protected function column_default( $order, $column ): string {
		return '';
	}
}
