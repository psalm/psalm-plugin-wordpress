# MissingPermissionCallback

The REST route has no `permission_callback`, so WordPress doesn't check who calls it. Every visitor can use the route, also without logging in. WordPress mentions this only in debug mode (`WP_DEBUG`).

## Example

The comment shows what Psalm prints. Here everybody can delete orders:

```php
add_action( 'rest_api_init', function (): void {
    // MissingPermissionCallback: The REST endpoint has no "permission_callback", so WordPress
    // does not check who calls it. Pass a callback that checks the permission, or
    // "__return_true" if it is public on purpose
    register_rest_route( 'shop/v1', '/orders/(?P<id>\d+)', [
        'methods'  => 'DELETE',
        'callback' => 'shop_delete_order',
    ] );
} );
```

Add a function that returns `true` only for users who may do this:

```php
add_action( 'rest_api_init', function (): void {
    register_rest_route( 'shop/v1', '/orders/(?P<id>\d+)', [
        'methods'             => 'DELETE',
        'callback'            => 'shop_delete_order',
        'permission_callback' => fn(): bool => current_user_can( 'manage_options' ),
    ] );
} );

function shop_delete_order( WP_REST_Request $request ): bool {
    return (bool) wp_delete_post( (int) $request['id'], true );
}
```

## When it is not a mistake

If everybody may call the route, say so with `__return_true`. Then neither Psalm nor WordPress complains:

```php
add_action( 'rest_api_init', function (): void {
    register_rest_route( 'shop/v1', '/opening-hours', [
        'methods'             => 'GET',
        'callback'            => fn(): string => 'Mo-Fr 9-17',
        'permission_callback' => '__return_true',
    ] );
} );
```

You can also [silence the issue](index.md#silence-an-issue), but then WordPress still complains.

Psalm checks only options that are written as an array in the call. It doesn't report `register_rest_route( 'shop/v1', '/orders', $options )`.
