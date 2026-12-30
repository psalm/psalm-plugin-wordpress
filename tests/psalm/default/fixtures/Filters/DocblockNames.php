<?php // The names in a hook docblock are resolved as in any other docblock

namespace Filters\DocblockNames;

use WP_Post as Article;
use function Filters\DocblockNames\Functions\Order;
use function Filters\DocblockNames\Functions\{Coupon};
use const Filters\DocblockNames\Constants\Money;

final class Order {}
final class Coupon {}
final class Money {}

final class Cart {
	public function save( Order $order, Coupon $coupon, Money $money, \WP_Post $article ): void {
		/**
		 * @param Order            $order
		 * @param Coupon           $coupon
		 * @param Money            $money
		 * @param namespace\Order  $same
		 * @param article          $article Class names ignore the case.
		 * @param self             $cart
		 */
		do_action( 'docblock_names', $order, $coupon, $money, $order, $article, $this );
	}
}

abstract class Product {
	/** @param array{callback: int} $args */
	public function save( bool $is_new, array $args ): void {
		/**
		 * @param Boolean              $is_new
		 * @param array{...|int}       $broken
		 * @param array{callback: int} $args.
		 * @param Product              $this The callbacks know the class of their hook.
		 */
		do_action( 'docblock_names_' . $this->type(), $is_new, 1, $args, $this );
	}

	abstract protected function type(): string;
}

abstract class Book extends Product {}

add_action( 'docblock_names_book', static function ( bool $is_new, string $broken, array $args, Book $book ): void {}, 10, 4 );
add_action( 'docblock_names_book', static function ( bool $is_new, string $broken, int $args ): void {}, 10, 3 ); // error: InvalidArgument "expects callable[impure](bool, mixed, array{callback: int})"

add_action( 'docblock_names', static function ( Order $order, Coupon $coupon, Money $money, Order $same, \WP_Post $article, Cart $cart ): void {}, 10, 6 );

add_action( 'docblock_names', static function ( int $a, int $b, int $c, int $d, int $e, int $f ): void {}, 10, 6 ); // error: InvalidArgument "expects callable[impure](Filters\DocblockNames\Order, Filters\DocblockNames\Coupon, Filters\DocblockNames\Money, Filters\DocblockNames\Order, WP_Post, Filters\DocblockNames\Cart)"
