<?php

namespace PsalmWordPress\Tests;

use Psalm\Tests\Traits\InvalidCodeAnalysisTestTrait;
use Psalm\Tests\Traits\ValidCodeAnalysisTestTrait;

class FiltersTest extends BaseTestCase
{
    use InvalidCodeAnalysisTestTrait;
    use ValidCodeAnalysisTestTrait;

    /**
     * @return iterable<string,array{string,assertions?:array<string,string>,error_levels?:string[]}>
     */
    public static function providerValidCodeParse(): iterable
    {
        return [
            'add_filter with docblock' => [
                <<<'EOD'
				<?php
				$missing_sizes = array();
				$image_meta = array();

				/**
				 * @param array $missing_sizes Array with the missing image sub-sizes.
				 * @param array $image_meta    The image meta data.
				 * @param int   $attachment_id The image attachment post ID.
				 */
				$result = apply_filters( 'test_get_missing_image_subsizes', $missing_sizes, $image_meta, 3 );

				add_filter( 'test_get_missing_image_subsizes', function ( array $sizes, array $image_meta, int $attachment_id ) {
					return $sizes;
				}, 10, 3 );
				EOD,
            ],
            'add_filter with no docblock' => [
                <<<'EOD'
				<?php
				/** @psalm-suppress MixedAssignment */
				$result = apply_filters( 'test_filter', true, 1, 1.1 );

				add_filter( 'test_filter', function ( bool $param1, int $param2, float $param3 ) {
					return false;
				}, 10, 3 );
				EOD,
            ],
            'add_filter with double apply_filters call' => [
                <<<'EOD'
				<?php
				/**
				 * @param int $missing_sizes
				 * @param int $image_meta
				 * @param int $attachment_id
				 */
				$result = apply_filters( 'test_filter', 1, 2, 3 );

				/** documented above */
				$result = apply_filters( 'test_filter', 15, 1, 2 );

				add_filter( 'test_filter', function ( int $param1, int $param2, int $param3 ) {
					return 1;
				}, 10, 3 );
				EOD,
            ],
            'add_filter with a constant as hook name' => [
                <<<'EOD'
				<?php
				const PER_PAGE_HOOK = 'test_per_page';

				/**
				 * @param int $per_page The number of items.
				 */
				$result = apply_filters( PER_PAGE_HOOK, 10 );

				add_filter( PER_PAGE_HOOK, function ( int $per_page ) {
					return $per_page + 1;
				} );
				EOD,
            ],
            'add_filter to an unknown hook takes the arguments of add_filter' => [
                <<<'EOD'
				<?php
				/** @psalm-suppress HookNotFound */
				add_filter( 'test_unknown_hook', function () {
					return 1;
				}, 10, 2 );
				EOD,
            ],
            'add_filter to an action takes the arguments of add_filter' => [
                <<<'EOD'
				<?php
				do_action( 'test_action' );

				/** @psalm-suppress HookNotFound */
				add_filter( 'test_action', function () {
					return 1;
				} );
				EOD,
            ],
            'add_filter in a global namespace block after a named one' => [
                <<<'EOD'
				<?php
				namespace Shop {
					use Shop\Catalog\Product as Item;

					function noop(): void {}
				}

				namespace {
					final class Item {}

					/**
					 * @param Item $item The item.
					 */
					$result = apply_filters( 'test_global_namespace_block', new Item() );

					add_filter( 'test_global_namespace_block', function ( Item $item ) {
						return $item;
					} );
				}
				EOD,
            ],
        ];
    }

    /**
     * @return iterable<string,array{string,error_message:string,2?:string[],3?:bool,4?:string}>
     */
    public static function providerInvalidCodeParse(): iterable
    {
        return [
            'add_filter fails wrong types' => [
                <<<'EOD'
				<?php
				/**
				 * @param array $missing_sizes Array with the missing image sub-sizes.
				 * @param array $image_meta    The image meta data.
				 * @param int   $attachment_id The image attachment post ID.
				 */
				$result = apply_filters( 'test_get_missing_image_subsizes', 1, 2, 3 );

				add_filter( 'test_get_missing_image_subsizes', function ( int $sizes, array $image_meta, int $attachment_id ) {
					return $sizes;
				}, 10, 3 );
				EOD,
                'error_message' => 'InvalidArgument',
            ],
            'add_filter fails wrong types with a constant of a namespace as hook name' => [
                <<<'EOD'
				<?php
				namespace Shop;

				const PER_PAGE_HOOK = 'test_shop_per_page';

				/**
				 * @param int $per_page The number of items.
				 */
				$result = apply_filters( PER_PAGE_HOOK, 10 );

				add_filter( PER_PAGE_HOOK, function ( array $per_page ) {
					return 1;
				} );
				EOD,
                'error_message' => 'InvalidArgument',
            ],
            'add_filter no type found' => [
                <<<'EOD'
				<?php
				$foo = 1;
				$result = apply_filters( 'test_get_missing_image_subsizes', $foo );

				add_filter( 'test_get_missing_image_subsizes', function ( int $param ) {
					return 1;
				} );
				EOD,
                'error_message' => 'InvalidArgument',
            ],
            'add_filter instead of add_action' => [
                <<<'EOD'
				<?php
				do_action( 'test_action' );

				add_filter( 'test_action', function () {
					echo 'some stuff';
				} );
				EOD,
                'error_message' => 'HookNotFound',
            ],
        ];
    }
}
