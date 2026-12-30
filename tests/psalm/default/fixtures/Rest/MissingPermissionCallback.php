<?php // an endpoint without the required permission_callback is reported

namespace Rest\MissingPermissionCallback;

function list_orders(): void {}

function delete_order(): void {}

register_rest_route('shop/v1', '/orders', ['callback' => __NAMESPACE__ . '\list_orders']); // error: MissingPermissionCallback "so WordPress does not check who calls it"

register_rest_route(args: [ // error: MissingPermissionCallback "so WordPress does not check who calls it"
    'methods' => \WP_REST_Server::DELETABLE,
    'callback' => delete_order(...),
], route: '/orders/(?P<id>\d+)', route_namespace: 'shop/v1');

// a list of endpoints
register_rest_route('shop/v1', '/orders/(?P<id>\d+)', [
    [
        'methods' => 'GET',
        'callback' => list_orders(...),
        'permission_callback' => '__return_true',
    ],
    [ // error: MissingPermissionCallback "so WordPress does not check who calls it"
        'methods' => 'DELETE',
        'callback' => delete_order(...),
        'args' => ['permission_callback' => ['type' => 'string']],
    ],
    'schema' => '__return_empty_array',
]);

/** @psalm-suppress MissingPermissionCallback */
register_rest_route('shop/v1', '/orders', ['callback' => list_orders(...)]);
