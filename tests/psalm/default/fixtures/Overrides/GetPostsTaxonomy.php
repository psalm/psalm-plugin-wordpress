<?php // get_posts() takes the query variable of a custom taxonomy

namespace Overrides\GetPostsTaxonomy;

use function Psalm\Testing\assertType;

$posts = get_posts( [ 'post_type' => 'book', 'genre' => 'fiction' ] );
$ids = get_posts( [ 'fields' => 'ids', 'genre' => 'fiction' ] );
assertType( 'array<int, \WP_Post>', $posts );
assertType( 'array<int, int>', $ids );
