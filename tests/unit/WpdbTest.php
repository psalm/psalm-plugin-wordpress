<?php

namespace PsalmWordPress\Tests;

use Psalm\Tests\Traits\InvalidCodeAnalysisTestTrait;
use Psalm\Tests\Traits\ValidCodeAnalysisTestTrait;

class WpdbTest extends BaseTestCase
{
    use InvalidCodeAnalysisTestTrait;
    use ValidCodeAnalysisTestTrait;

    /**
     * @return iterable<string,array{string,assertions?:array<string,string>,error_levels?:string[]}>
     */
    public static function providerValidCodeParse(): iterable
    {
        return [
            'prepare with separate values and with one array' => [
                <<<'EOD'
				<?php
				function find( wpdb $wpdb, string $table, ?string $name, int ...$ids ): void {
					$wpdb->prepare( "SELECT * FROM $table" );
					$wpdb->prepare( "SELECT * FROM $table WHERE a = %d AND b = %s AND c = %s", 1, 'x', $name );
					$wpdb->prepare( "SELECT * FROM $table WHERE a = %d AND b = %s AND c = %s", [ 1, 'x', $name ] );
					$wpdb->prepare( "SELECT * FROM $table WHERE a IN (%d, %d)", ...$ids );
				}
				EOD,
            ],
            'query with a prepared statement' => [
                <<<'EOD'
				<?php
				function remove( wpdb $wpdb, int $id ): void {
					$wpdb->query( $wpdb->prepare( 'DELETE FROM t WHERE a = %d', $id ) );
				}
				EOD,
            ],
            'get_results for each output mode' => [
                <<<'EOD'
				<?php
				$wpdb = new wpdb( '', '', '', '' );
				$sql = $wpdb->prepare( 'SELECT * FROM t WHERE a = %d', 1 );
				$default = $wpdb->get_results( $sql );
				$object = $wpdb->get_results( $sql, OBJECT );
				$object_k = $wpdb->get_results( $sql, OBJECT_K );
				$array_a = $wpdb->get_results( $sql, ARRAY_A );
				$array_n = $wpdb->get_results( $sql, ARRAY_N );
				EOD,
                'assertions' => [
                    '$default===' => 'list<stdClass>|null',
                    '$object===' => 'list<stdClass>|null',
                    '$object_k===' => 'array<array-key, stdClass>|null',
                    '$array_a===' => 'list<array<array-key, mixed>>|null',
                    '$array_n===' => 'list<array<int, mixed>>|null',
                ],
            ],
            'get_row for each output mode' => [
                <<<'EOD'
				<?php
				$wpdb = new wpdb( '', '', '', '' );
				$sql = $wpdb->prepare( 'SELECT * FROM t WHERE a = %d', 1 );
				$default = $wpdb->get_row( $sql );
				$object = $wpdb->get_row( $sql, OBJECT );
				$array_a = $wpdb->get_row( $sql, ARRAY_A );
				$array_n = $wpdb->get_row( $sql, ARRAY_N );
				EOD,
                'assertions' => [
                    '$default===' => 'null|stdClass',
                    '$object===' => 'null|stdClass',
                    '$array_a===' => 'array<array-key, mixed>|null',
                    '$array_n===' => 'list<mixed>|null',
                ],
            ],
        ];
    }

    /**
     * @return iterable<string,array{string,error_message:string,error_levels?:string[]}>
     */
    public static function providerInvalidCodeParse(): iterable
    {
        return [
            'prepare with an object as the query' => [
                <<<'EOD'
				<?php
				function find( wpdb $wpdb, WP_Post $post ): void {
					$wpdb->prepare( $post, 1 );
				}
				EOD,
                'error_message' => 'InvalidArgument',
            ],
            'prepare with an object as a later value' => [
                <<<'EOD'
				<?php
				function find( wpdb $wpdb, WP_Post $post ): void {
					$wpdb->prepare( 'SELECT * FROM t WHERE a = %d AND b = %s', 1, $post );
				}
				EOD,
                'error_message' => 'InvalidArgument',
            ],
            'get_results with an object as the query' => [
                <<<'EOD'
				<?php
				function find( wpdb $wpdb, WP_Post $post ): void {
					$wpdb->get_results( $post );
				}
				EOD,
                'error_message' => 'InvalidArgument',
            ],
        ];
    }
}
