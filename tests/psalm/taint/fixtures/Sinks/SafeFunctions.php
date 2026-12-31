<?php // Functions that check the value themselves, or whose result is not reported

namespace Sinks\SafeFunctions;

/** @var string $input */
$input = $_GET['input'];

// the same input is reported in a function that does not check it
wp_redirect( $input ); // error: TaintedRedirect

wp_safe_redirect( $input );
wp_safe_remote_get( $input );
wp_safe_remote_post( $input );
download_url( $input );

wp_redirect( esc_url_raw( $input ) );
wp_redirect( wp_validate_redirect( $input ) );
wp_remote_get( esc_url_raw( $input ) );
wp_delete_file( sanitize_file_name( $input ) );
