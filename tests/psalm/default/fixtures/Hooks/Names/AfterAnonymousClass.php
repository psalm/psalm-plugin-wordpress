<?php // An anonymous class with arguments changes neither the namespace nor the imports of the hooks after it

namespace Hooks\Names\AfterAnonymousClass;

use WP_Post as Post;

final class Order {}

$logger = new class( 'shop' ) {
	public function __construct( public readonly string $channel ) {}
};
echo $logger->channel;

/**
 * @param Order $order
 * @param Post $page
 */
do_action( 'after_anonymous_class_paid', new Order(), new Post( new \stdClass() ) );

add_action( 'after_anonymous_class_paid', function ( Order $order, Post $page ): void {}, 10, 2 );
add_action( 'after_anonymous_class_paid', function ( Post $order ): void {} ); // error: InvalidArgument "expects"
