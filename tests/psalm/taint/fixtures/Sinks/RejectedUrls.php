<?php // WordPress checks the URLs of requests itself with this filter

namespace Sinks\RejectedUrls;

add_filter( 'http_request_reject_unsafe_urls', '__return_true' );

/** @var string $url */
$url = $_GET['url'];
wp_remote_get( $url );
