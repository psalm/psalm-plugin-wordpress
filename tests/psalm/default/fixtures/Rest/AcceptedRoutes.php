<?php // public endpoints and options that are not fully written in the call are accepted

namespace Rest\AcceptedRoutes;

const PERMISSION = 'permission_callback';

function submit(): void {}

// a login or a contact form is public on purpose
register_rest_route('shop/v1', '/contact', [
    'methods' => 'POST',
    'callback' => submit(...),
    'permission_callback' => '__return_true',
]);

// no endpoint
register_rest_route('shop/v1', '/empty');
register_rest_route('shop/v1', '/schema', ['schema' => '__return_empty_array']);

// all endpoints have a parameter with the name "callback"
register_rest_route('shop/v1', '/jsonp', [
    'args' => ['callback' => ['type' => 'string']],
    ['callback' => submit(...), 'permission_callback' => '__return_true'],
]);

/** @param array{permission_callback: callable-string} $common */
function register(array $common): void
{
    register_rest_route('shop/v1', '/spread', ['callback' => submit(...), ...$common]);
    register_rest_route('shop/v1', '/sum', ['callback' => submit(...)] + $common);
    register_rest_route('shop/v1', '/key', ['callback' => submit(...), PERMISSION => 'is_user_logged_in']);
    register_rest_route('shop/v1', '/list', [['callback' => submit(...), ...$common]]);
    // WordPress shows its notice, but Psalm does not know that $common has no callback
    register_rest_route('shop/v1', '/options', [['callback' => submit(...)], ...$common]);

    // the closure adds the key after Psalm has read it
    $options = ['callback' => submit(...)];
    $protect = static function () use (&$options): void {
        $options['permission_callback'] = 'is_user_logged_in';
    };
    $protect();
    register_rest_route('shop/v1', '/variable', $options);
}
