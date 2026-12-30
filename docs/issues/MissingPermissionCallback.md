# MissingPermissionCallback

The REST route has no `permission_callback`, so WordPress doesn't check who calls it. Every visitor can use the route, also without logging in. WordPress mentions this only in debug mode (`WP_DEBUG`).

## Example

The comment shows what Psalm prints. Here everybody can empty the cache of the shop:

```php
add_action( 'rest_api_init', function (): void {
    // MissingPermissionCallback: The REST endpoint has no "permission_callback", so WordPress
    // does not check who calls it. Pass a callback that checks the permission, or
    // "__return_true" if it is public on purpose
    register_rest_route( 'shop/v1', '/cache', [
        'methods'  => 'DELETE',
        'callback' => 'shop_empty_cache',
    ] );
} );
```

Add a function that returns `true` only for users who may do this:

```php
add_action( 'rest_api_init', function (): void {
    register_rest_route( 'shop/v1', '/cache', [
        'methods'             => 'DELETE',
        'callback'            => 'shop_empty_cache',
        'permission_callback' => fn(): bool => current_user_can( 'manage_options' ),
    ] );
} );

function shop_empty_cache(): bool {
    return delete_transient( 'shop_products' );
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

## Silence the issue

The comment belongs above `register_rest_route()`. WordPress still complains in debug mode:

```php
add_action( 'rest_api_init', function (): void {
    /** @psalm-suppress MissingPermissionCallback */
    register_rest_route( 'shop/v1', '/opening-hours', [
        'methods'  => 'GET',
        'callback' => fn(): string => 'Mo-Fr 9-17',
    ] );
} );
```

There are [more ways to silence an issue](index.md#silence-an-issue), for example for a whole directory.

## Limits

Psalm checks the arguments of the route only if they are written as an array in the call. It doesn't report `register_rest_route( 'shop/v1', '/cache', $args )`.
