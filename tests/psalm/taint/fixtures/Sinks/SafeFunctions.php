<?php // Functions that check the value themselves or make it safe

namespace Sinks\SafeFunctions;

/** @var string $input */
$input = $_GET['input'];

wp_safe_redirect( $input );
wp_safe_remote_get( $input );
wp_safe_remote_post( $input );
download_url( $input );

wp_redirect( esc_url_raw( $input ) );
wp_remote_get( esc_url_raw( $input ) );
wp_delete_file( sanitize_file_name( $input ) );

// the same input is reported without them
wp_redirect( $input ); // error: TaintedRedirect
