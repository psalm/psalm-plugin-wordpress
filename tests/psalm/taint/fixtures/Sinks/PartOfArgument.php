<?php // User input that is only a part of a URL or a path

namespace Sinks\PartOfArgument;

/** @var string $id */
$id = $_GET['id'];
$api = get_home_url();

// the whole URL
wp_remote_get( $id ); // error: TaintedSSRF

wp_remote_get( $api . '/orders/' . $id );
wp_remote_get( "$api/orders/$id" );
wp_remote_get( $api, [ 'body' => $id ] );
wp_redirect( $api . '?' . http_build_query( [ 'id' => $id ] ) );
wp_redirect( sprintf( '%s/orders/%s', $api, $id ) );

// PHP functions are reported as before
echo file_get_contents( $api . $id ); // error: TaintedFile, TaintedSSRF
