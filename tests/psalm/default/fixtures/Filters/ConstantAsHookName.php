<?php // A hook named by a constant is found, in the global namespace and in a named one

// add_filter with a constant as hook name
namespace {
	const CONSTANT_AS_HOOK_NAME_PER_PAGE = 'constant_as_hook_name_per_page';

	/**
	 * @param int $per_page The number of items.
	 */
	$result = apply_filters( CONSTANT_AS_HOOK_NAME_PER_PAGE, 10 );

	add_filter( CONSTANT_AS_HOOK_NAME_PER_PAGE, function ( int $per_page ) {
		return $per_page + 1;
	} );
}

// add_filter fails wrong types with a constant of a namespace as hook name
namespace Filters\ConstantAsHookName {
	const PER_PAGE_HOOK = 'constant_as_hook_name_shop_per_page';

	/**
	 * @param int $per_page The number of items.
	 */
	$result = apply_filters( PER_PAGE_HOOK, 10 );

	add_filter( PER_PAGE_HOOK, function ( array $per_page ) { // error: InvalidArgument "expects callable[impure](int):int"
		return 1;
	} );
}
