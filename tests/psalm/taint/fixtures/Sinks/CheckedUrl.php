<?php // User input after a check of WordPress

namespace Sinks\CheckedUrl;

/** @var string $url */
$url = $_GET['url'];
if ( wp_http_validate_url( $url ) !== false ) {
    wp_remote_get( $url );
}

/** @var string $to */
$to = $_GET['to'];
$is_valid = wp_validate_redirect( $to ) !== '';
if ( $is_valid ) {
    wp_redirect( $to );
}

/** @var string $template */
$template = $_GET['template'];
if ( 0 === validate_file( $template, [ 'list.php' ] ) ) {
    load_template( $template );
}

// none of them checks serialized data
maybe_unserialize( $to ); // error: TaintedUnserialize
