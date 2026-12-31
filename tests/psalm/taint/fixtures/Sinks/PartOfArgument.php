<?php // User input that is only a part of a URL or a path

namespace Sinks\PartOfArgument;

/** @var string $id */
$id = $_GET['id'];

final class Api {
    private string $url = 'https://api.example.com';

    private string $order = '';

    public function get( string $id ): void {
        wp_remote_get( $this->url . '/orders/' . $id );
        wp_remote_get( sprintf( '%s/orders/%s', $this->url, $id ) );
        wp_remote_get( "$this->url?" . http_build_query( [ 'id' => $id ] ) );
        wp_remote_get( $this->url, [ 'body' => $id ] );
    }

    public function set_order( string $order ): void {
        $this->order = $order;
    }

    public function get_order(): void {
        wp_remote_get( $this->order );
    }
}

$api = new Api();
$api->get( $id );
$api->set_order( $id );

wp_redirect( admin_url( 'post.php' ) . '?post=' . $id );
wp_redirect( $_SERVER['REQUEST_URI'] ?? '' );

// the whole URL
wp_remote_get( $id ); // error: TaintedSSRF
