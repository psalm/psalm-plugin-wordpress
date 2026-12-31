<?php // User input that another function gets before, which may check it

namespace Sinks\CheckedInput;

function validated_url(): void {
    /** @var string $url */
    $url = $_GET['url'];
    if ( wp_http_validate_url( $url ) !== false ) {
        wp_remote_get( $url );
    }
}

function validated_redirect(): void {
    /** @var string $to */
    $to = $_GET['to'];
    $is_valid = wp_validate_redirect( $to ) !== '';
    if ( $is_valid ) {
        wp_redirect( $to );
    }
}

function known_file(): void {
    /** @var string $file */
    $file = $_GET['file'];
    if ( validate_file( $file, [ 'list.php' ] ) === 0 ) {
        load_template( $file );
    }
}

function known_url(): void {
    /** @var string $to */
    $to = $_GET['to'];
    if ( in_array( $to, [ admin_url( 'edit.php' ), admin_url( 'profile.php' ) ], true ) ) {
        wp_redirect( $to );
    }
}

function own_check(): void {
    if ( isset( $_GET['to'] ) && is_string( $_GET['to'] ) && is_own_url( wp_unslash( $_GET['to'] ) ) ) {
        wp_redirect( wp_unslash( $_GET['to'] ) );
    }
}

function is_own_url( string $url ): bool {
    return str_starts_with( $url, home_url( '/' ) );
}

function other_spelling(): void {
    if ( isset( $_GET[ "to" ] ) && is_string( $_GET[ "to" ] ) && hash_equals( admin_url( 'edit.php' ), $_GET[ "to" ] ) ) {
        wp_redirect( $_GET[ "to" ] );
    }
}

function later_request(): void {
    /** @var string $url */
    $url = $_GET['url'];
    if ( wp_http_validate_url( $url ) === false ) {
        return;
    }

    add_action( 'shutdown', function () use ( $url ): void {
        wp_remote_get( $url );
    } );
}

function not_checked(): void {
    /** @var string $to */
    $to = $_GET['to'];
    if ( ! empty( $to ) && current_user_can( 'read' ) ) {
        wp_redirect( $to ); // error: TaintedRedirect
    }
}
