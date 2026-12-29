<?php // wp_list_pluck() keeps the range of post IDs in values and keys

// psalm-tester: requires php-stubs/wordpress-stubs ^7.1

namespace ListPluck\PostIds;

use function Psalm\Testing\assertType;

/** @return list<\WP_Post> */
function posts(): array { return []; }
/** @return array<string, \WP_Post> */
function keyed_posts(): array { return []; }
/** @return non-empty-list<\WP_Post> */
function some_posts(): array { return [ new \WP_Post( new \stdClass() ) ]; }

// a list of objects stays a list
$ids = wp_list_pluck( posts(), 'ID' );
assertType( 'list<int<0, max>>', $ids );

// string keys are kept
$ids = wp_list_pluck( keyed_posts(), 'ID' );
assertType( 'array<string, int<0, max>>', $ids );

// an index key makes the keys
$titles = wp_list_pluck( some_posts(), 'post_title', 'ID' );
assertType( 'non-empty-array<int<0, max>, string>', $titles );

// a falsy index key keeps the keys
$ids = wp_list_pluck( posts(), 'ID', '' );
assertType( 'list<int<0, max>>', $ids );

// named arguments
$titles = wp_list_pluck( field: 'post_title', index_key: 'ID', input_list: posts() );
assertType( 'array<int<0, max>, string>', $titles );
