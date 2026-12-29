<?php // The docblock of a hook resolves imported, grouped and local class names

namespace Filters\ImportedDocblockTypes;

use WP_Post;
use WP_Term as Term;
use WpOrg\Requests\{Response, Cookie as RequestCookie, Auth\Basic, Proxy\Http as HttpProxy};

final class Order {}

function fire( WP_Post $post, Term $term, Response $response, RequestCookie $cookie, Basic $auth, HttpProxy $proxy, Order $order ): void {
	/**
	 * @param WP_Post       $post
	 * @param Term          $term
	 * @param Response      $response
	 * @param RequestCookie $cookie
	 * @param Basic         $auth
	 * @param HttpProxy     $proxy
	 * @param Order         $order
	 */
	do_action( 'imported_docblock_types', $post, $term, $response, $cookie, $auth, $proxy, $order );
}

add_action( 'imported_docblock_types', static function ( \WP_Post $post, \WP_Term $term, \WpOrg\Requests\Response $response, \WpOrg\Requests\Cookie $cookie, \WpOrg\Requests\Auth\Basic $auth, \WpOrg\Requests\Proxy\Http $proxy, \Filters\ImportedDocblockTypes\Order $order ): void {}, 10, 7 );

add_action( 'imported_docblock_types', static function ( int $a, int $b, int $c, int $d, int $e, int $f, int $g ): void {}, 10, 7 ); // error: InvalidArgument "Argument 2 of add_action expects callable[impure](WP_Post, WP_Term, WpOrg\Requests\Response, WpOrg\Requests\Cookie, WpOrg\Requests\Auth\Basic, WpOrg\Requests\Proxy\Http, Filters\ImportedDocblockTypes\Order), but Closure[pure](int, int, int, int, int, int, int):void provided"
