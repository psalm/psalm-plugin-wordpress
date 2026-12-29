<?php // get_post() with ARRAY_A returns a non-empty array or null

// psalm-tester: requires php-stubs/wordpress-stubs ^7.1

namespace Constants\GetPostArrayA;

use function Psalm\Testing\assertType;

// get_post with ARRAY_A
$post = get_post( 1, ARRAY_A );
assertType( 'non-empty-array<string, mixed>|null', $post );
