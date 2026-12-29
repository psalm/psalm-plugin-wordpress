<?php // A filter callback is checked against the types of the apply_filters() docblock

namespace Filters\DocblockTypes;

// add_filter with docblock
$missing_sizes = array();
$image_meta = array();

/**
 * @param array $missing_sizes Array with the missing image sub-sizes.
 * @param array $image_meta    The image meta data.
 * @param int   $attachment_id The image attachment post ID.
 */
$result = apply_filters( 'docblock_types_missing_sizes', $missing_sizes, $image_meta, 3 );

add_filter( 'docblock_types_missing_sizes', function ( array $sizes, array $image_meta, int $attachment_id ) {
	return $sizes;
}, 10, 3 );

// add_filter with no docblock
/** @psalm-suppress MixedAssignment */
$result = apply_filters( 'docblock_types_undocumented', true, 1, 1.1 );

add_filter( 'docblock_types_undocumented', function ( bool $param1, int $param2, float $param3 ) {
	return false;
}, 10, 3 );

// add_filter with double apply_filters call
/**
 * @param int $missing_sizes
 * @param int $image_meta
 * @param int $attachment_id
 */
$result = apply_filters( 'docblock_types_applied_twice', 1, 2, 3 );

/** documented above */
$result = apply_filters( 'docblock_types_applied_twice', 15, 1, 2 );

add_filter( 'docblock_types_applied_twice', function ( int $param1, int $param2, int $param3 ) {
	return 1;
}, 10, 3 );

// add_filter fails wrong types
/**
 * @param array $missing_sizes Array with the missing image sub-sizes.
 * @param array $image_meta    The image meta data.
 * @param int   $attachment_id The image attachment post ID.
 */
$result = apply_filters( 'docblock_types_wrong', 1, 2, 3 ); // error: InvalidArgument "Argument 2 of apply_filters", InvalidArgument "Argument 3 of apply_filters"

add_filter( 'docblock_types_wrong', function ( int $sizes, array $image_meta, int $attachment_id ) { // error: InvalidArgument "expects callable[impure](array<array-key, mixed>"
	return $sizes;
}, 10, 3 );

// add_filter no type found: a later call without a docblock keeps the types of the first case
$foo = 1;
$result = apply_filters( 'docblock_types_missing_sizes', $foo ); // error: InvalidArgument "Argument 2 of apply_filters"

add_filter( 'docblock_types_missing_sizes', function ( int $param ) { // error: InvalidArgument "but Closure[pure](int):1 provided"
	return 1;
} );
