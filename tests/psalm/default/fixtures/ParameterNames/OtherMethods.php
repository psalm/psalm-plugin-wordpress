<?php // Another parameter name than the one of a method that is not of WordPress is reported

namespace ParameterNames\OtherMethods;

abstract class Page {
	public function render( string $title ): string {
		return $title;
	}
}

abstract class Book_Page extends Page {
	#[\Override]
	public function render( string $name ): string { // error: ParamNameMismatch "wrong name $name, expecting $title"
		return $name;
	}
}

// WordPress does not have the method
abstract class Product_Table extends \WP_List_Table {
	public function price( int $product_id ): string {
		return 'Price of ' . $product_id;
	}
}

abstract class Book_Table extends Product_Table {
	#[\Override]
	public function price( int $book_id ): string { // error: ParamNameMismatch "wrong name $book_id, expecting $product_id"
		return 'Book price of ' . $book_id;
	}
}

// the project overrides the WordPress method twice
abstract class Shop_Menu extends \Walker {
	#[\Override]
	public function end_el( &$output, $item, $depth = 0, $args = [] ): void {}
}

abstract class Footer_Menu extends Shop_Menu {
	#[\Override]
	public function end_el( &$output, $link, $depth = 0, $args = [] ): void {} // error: ParamNameMismatch "wrong name $link, expecting $item"
}

// a class of WP-CLI
abstract class Product_Fetcher extends \WP_CLI\Fetchers\Base {
	#[\Override]
	public function get( $id ): bool { // error: ParamNameMismatch "wrong name $id, expecting $arg"
		return '' !== $id;
	}
}

// a library that WordPress bundles
final class Cache_Key implements \SimplePie\Cache\NameFilter {
	#[\Override]
	public function filter( string $url ): string { // error: ParamNameMismatch "wrong name $url, expecting $name"
		return $url;
	}
}
