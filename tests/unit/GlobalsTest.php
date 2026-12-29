<?php

namespace PsalmWordPress\Tests;

use Psalm\Plugin\RegistrationInterface;
use Psalm\Tests\Traits\InvalidCodeAnalysisTestTrait;
use Psalm\Tests\Traits\ValidCodeAnalysisTestTrait;
use PsalmWordPress\Plugin;

class GlobalsTest extends BaseTestCase
{
    use InvalidCodeAnalysisTestTrait;
    use ValidCodeAnalysisTestTrait;

    public function testGlobalsOfTheUserAreKept(): void
    {
        $config = $this->project_analyzer->getConfig();
        $config->globals = [ '$wp_query' => 'WP_Query|null' ];

        (new Plugin())($this->createStub(RegistrationInterface::class));

        $this->assertSame('WP_Query|null', $config->globals['$wp_query']);
        $this->assertSame('wpdb', $config->globals['$wpdb']);
    }

    public function testNoGlobalsWithoutDefaultStubs(): void
    {
        $config = $this->project_analyzer->getConfig();
        $config->globals = [];

        (new Plugin())(
            $this->createStub(RegistrationInterface::class),
            new \SimpleXMLElement('<pluginClass><useDefaultStubs value="false" /></pluginClass>'),
        );

        $this->assertSame([], $config->globals);
    }

    /**
     * @return iterable<string,array{string,assertions?:array<string,string>,error_levels?:string[]}>
     */
    public static function providerValidCodeParse(): iterable
    {
        return [
            'method call on global $wpdb' => [
                <<<'EOD'
				<?php
				function run_query(): void {
					global $wpdb;
					$wpdb->query( 'SELECT 1' );
				}
				EOD,
            ],
            'inline @var wins over the type of the global' => [
                <<<'EOD'
				<?php
				function numeric_version(): int {
					/** @var int $wp_version */
					global $wp_version;
					return $wp_version;
				}
				EOD,
            ],
            'wpdb->last_error is forgotten after the next query' => [
                <<<'EOD'
				<?php
				function run_queries(): void {
					global $wpdb;
					$wpdb->query( 'A' );
					if ( $wpdb->last_error ) {
						return;
					}
					$wpdb->query( 'B' );
					if ( $wpdb->last_error ) {
						return;
					}
				}
				EOD,
            ],
            'an assigned wpdb->last_error is forgotten after a query' => [
                <<<'EOD'
				<?php
				function read_rows(): void {
					global $wpdb;
					$wpdb->last_error = '';
					$wpdb->num_queries = 0;
					$wpdb->get_results( 'B' );
					if ( $wpdb->last_error ) {
						return;
					}
					if ( $wpdb->num_queries === 0 ) {
						return;
					}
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
            'unknown method on global $wpdb' => [
                <<<'EOD'
				<?php
				function run_query(): void {
					global $wpdb;
					$wpdb->no_such_method();
				}
				EOD,
                'error_message' => 'UndefinedMethod',
            ],
        ];
    }
}
