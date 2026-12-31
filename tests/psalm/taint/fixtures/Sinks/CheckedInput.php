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

function closure_after_the_check(): void {
    /** @var string $url */
    $url = $_GET['url'];
    if ( wp_http_validate_url( $url ) === false ) {
        return;
    }

    $log = static function ( string $message ): void {
        error_log( $message );
    };
    $log( 'request' );
    wp_remote_get( $url );
}

function any_key( string $key ): void {
    if ( isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) && is_own_url( $_GET[ $key ] ) ) {
        wp_redirect( $_GET[ $key ] );
    }
}

function checked_copy(): void {
    /** @var string $raw */
    $raw = $_GET['url'];
    $url = $raw;
    if ( wp_http_validate_url( $url ) !== false ) {
        wp_remote_get( $raw );
    }
}

function numeric_key(): void {
    if ( isset( $_GET['0'] ) && is_string( $_GET['0'] ) && is_own_url( $_GET['0'] ) ) {
        wp_redirect( $_GET['0'] );
    }
}

function key_in_a_variable(): void {
    $key = 'to';
    if ( isset( $_GET['to'], $_GET[ $key ] ) && is_string( $_GET['to'] ) && is_own_url( $_GET['to'] ) && is_string( $_GET[ $key ] ) ) {
        wp_redirect( $_GET[ $key ] );
    }
}

function not_checked(): void {
    /** @var string $to */
    $to = $_GET['to'];
    if ( ! empty( $to ) && current_user_can( 'read' ) ) {
        wp_redirect( $to ); // error: TaintedRedirect
    }
}

function only_the_nonce_is_checked(): void {
    if ( ! isset( $_GET['nonce'], $_GET['to'] ) || ! is_string( $_GET['nonce'] ) || ! is_string( $_GET['to'] ) ) {
        return;
    }

    if ( wp_verify_nonce( $_GET['nonce'], 'redirect' ) !== false ) {
        wp_redirect( $_GET['to'] ); // error: TaintedRedirect
    }
}
