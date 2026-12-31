<?php // User input that is the first argument of a dangerous WordPress function

namespace Sinks\Functions;

/** @var string $input */
$input = $_GET['input'];

wp_remote_get( $input ); // error: TaintedSSRF
wp_remote_head( $input ); // error: TaintedSSRF
wp_remote_post( $input, [ 'body' => 'x' ] ); // error: TaintedSSRF
wp_remote_request( $input ); // error: TaintedSSRF

maybe_unserialize( $input ); // error: TaintedUnserialize

wp_delete_file( $input ); // error: TaintedFile

load_template( $input ); // error: TaintedInclude

function redirect(): void {
    if ( isset( $_REQUEST['to'] ) && is_string( $_REQUEST['to'] ) ) {
        $to = sanitize_text_field( wp_unslash( $_REQUEST['to'] ) );
        \wp_redirect( esc_url( $to ) ); // error: TaintedRedirect
    }
}

/** @var string $json */
$json = $_POST['data'];
/** @var array{url: string} $data */
$data = json_decode( $json, true );
wp_remote_get( $data['url'] ); // error: TaintedSSRF

/** @var string $cart */
$cart = $_COOKIE['cart'];
maybe_unserialize( $cart ); // error: TaintedUnserialize
