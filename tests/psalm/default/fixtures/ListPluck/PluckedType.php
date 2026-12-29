<?php // The plucked type is checked where the value is used

declare(strict_types=1);

namespace ListPluck\PluckedType;

// a plucked int is not a string
/** @return non-empty-list<\WP_Post> */
function posts(): array { return [ new \WP_Post( new \stdClass() ) ]; }

echo strlen( wp_list_pluck( posts(), 'ID' )[0] ); // error: InvalidArgument "Argument 1 of strlen"
