<?php

namespace PsalmWordPress\Tests;

use Psalm\Tests\Traits\InvalidCodeAnalysisTestTrait;
use Psalm\Tests\Traits\ValidCodeAnalysisTestTrait;

class ListPluckTest extends BaseTestCase
{
    use InvalidCodeAnalysisTestTrait;
    use ValidCodeAnalysisTestTrait;

    /**
     * @return iterable<string,array{string,assertions?:array<string,string>}>
     */
    public static function providerValidCodeParse(): iterable
    {
        return [
            'a list of objects stays a list' => [
                <<<'EOD'
				<?php
				/** @return list<WP_Post> */
				function posts(): array { return []; }

				$ids = wp_list_pluck( posts(), 'ID' );
				EOD,
                'assertions' => ['$ids===' => 'list<int<0, max>>'],
            ],
            'an index key makes the keys' => [
                <<<'EOD'
				<?php
				/** @return non-empty-list<WP_Post> */
				function posts(): array { return [ new WP_Post( new stdClass() ) ]; }

				$titles = wp_list_pluck( posts(), 'post_title', 'ID' );
				EOD,
                'assertions' => ['$titles===' => 'non-empty-array<int<0, max>, string>'],
            ],
            'string keys are kept' => [
                <<<'EOD'
				<?php
				/** @return array<string, WP_Post> */
				function posts(): array { return []; }

				$ids = wp_list_pluck( posts(), 'ID' );
				EOD,
                'assertions' => ['$ids===' => 'array<string, int<0, max>>'],
            ],
            'an optional shape field may be null' => [
                <<<'EOD'
				<?php
				/** @return list<array{id: int, name?: string}> */
				function rows(): array { return []; }

				$names = wp_list_pluck( rows(), 'name' );
				EOD,
                'assertions' => ['$names===' => 'list<null|string>'],
            ],
            'a shape of rows keeps its keys' => [
                <<<'EOD'
				<?php
				$ids = wp_list_pluck( [ 'a' => [ 'id' => 1 ], 'b' => [ 'id' => 'x' ] ], 'id' );
				EOD,
                'assertions' => ['$ids===' => "array{a: 1, b: 'x'}"],
            ],
            'an unknown field is mixed' => [
                <<<'EOD'
				<?php
				/** @return list<WP_Post> */
				function posts(): array { return []; }

				$values = wp_list_pluck( posts(), 'nope' );
				EOD,
                'assertions' => ['$values===' => 'list<mixed>'],
            ],
            'a non-literal field is mixed' => [
                <<<'EOD'
				<?php
				/** @return array<string, WP_Post> */
				function posts(): array { return []; }

				function field(): string { return 'ID'; }

				$values = wp_list_pluck( posts(), field() );
				EOD,
                'assertions' => ['$values===' => 'array<string, mixed>'],
            ],
            'private properties are not read, @property is' => [
                <<<'EOD'
				<?php
				/** @property int $magic */
				final class Row {
					private string $hidden = '';

					public function __get( string $name ): int { return strlen( $this->hidden . $name ); }
				}

				/** @return list<Row> */
				function rows(): array { return []; }

				$hidden = wp_list_pluck( rows(), 'hidden' );
				$magic = wp_list_pluck( rows(), 'magic' );
				EOD,
                'assertions' => ['$hidden===' => 'list<mixed>', '$magic===' => 'list<int>'],
            ],
            'scalar rows are skipped' => [
                <<<'EOD'
				<?php
				/** @return list<WP_Term|int> */
				function terms(): array { return []; }

				$ids = wp_list_pluck( terms(), 'term_id' );
				EOD,
                'assertions' => ['$ids===' => 'array<int<0, max>, int>'],
            ],
            'a falsy index key keeps the keys' => [
                <<<'EOD'
				<?php
				/** @return list<WP_Post> */
				function posts(): array { return []; }

				$ids = wp_list_pluck( posts(), 'ID', '' );
				EOD,
                'assertions' => ['$ids===' => 'list<int<0, max>>'],
            ],
            'named arguments' => [
                <<<'EOD'
				<?php
				/** @return list<WP_Post> */
				function posts(): array { return []; }

				$titles = wp_list_pluck( field: 'post_title', index_key: 'ID', input_list: posts() );
				EOD,
                'assertions' => ['$titles===' => 'array<int<0, max>, string>'],
            ],
            'a string index field may still give an int key' => [
                <<<'EOD'
				<?php
				/** @return list<array{id: string, name: string}> */
				function rows(): array { return [ [ 'id' => '42', 'name' => 'Ann' ] ]; }

				$names = wp_list_pluck( rows(), 'name', 'id' );
				foreach ( $names as $key => $name ) {
					if ( is_int( $key ) ) {
						echo $key + 1, $name;
					}
				}
				EOD,
                'assertions' => ['$names===' => 'array<string, string>'],
            ],
            'a nullable index field adds int keys' => [
                <<<'EOD'
				<?php
				/** @return list<array{slug: ?string, id: int}> */
				function rows(): array { return []; }

				$ids = wp_list_pluck( rows(), 'id', 'slug' );
				EOD,
                'assertions' => ['$ids===' => 'array<int|string, int>'],
            ],
            'an @property index field adds int keys' => [
                <<<'EOD'
				<?php
				/** @property-read string $key */
				final class Row {
					public int $id = 1;

					public function __get( string $name ): string { return $name; }
				}

				/** @return list<Row> */
				function rows(): array { return []; }

				$ids = wp_list_pluck( rows(), 'id', 'key' );
				EOD,
                'assertions' => ['$ids===' => 'array<int|string, int>'],
            ],
        ];
    }

    /**
     * @return iterable<string,array{string,error_message:string}>
     */
    public static function providerInvalidCodeParse(): iterable
    {
        return [
            'a plucked int is not a string' => [
                <<<'EOD'
				<?php
				declare(strict_types=1);

				/** @return non-empty-list<WP_Post> */
				function posts(): array { return [ new WP_Post( new stdClass() ) ]; }

				echo strlen( wp_list_pluck( posts(), 'ID' )[0] );
				EOD,
                'error_message' => 'InvalidArgument',
            ],
        ];
    }
}
