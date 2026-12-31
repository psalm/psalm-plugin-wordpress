<?php // A hook that WordPress deprecated without a replacement is known, and not reported

namespace Hooks\DeprecatedInCore\WithoutReplacement;

add_action( 'delete_blog', function (int $blog_id, bool $drop): void {}, 10, 2 );
add_action( 'deleted_blog', function (string $blog_id): void {} ); // error: InvalidScalarArgument
