<?php

namespace PsalmWordPress\Tests;

use Psalm\Tests\Traits\ValidCodeAnalysisTestTrait;

class WpdbTest extends BaseTestCase
{
    use ValidCodeAnalysisTestTrait;

    /**
     * @return iterable<string,array{string,assertions?:array<string,string>,error_levels?:string[]}>
     */
    public static function providerValidCodeParse(): iterable
    {
        return [
            'a plugin registers its own table on $wpdb' => [
                <<<'EOD'
				<?php
				function has_table( wpdb $wpdb ): bool {
					return '' !== $wpdb->shop_orders;
				}

				function register_table( wpdb $wpdb ): void {
					$wpdb->shop_orders = $wpdb->prefix . 'shop_orders';
				}
				EOD,
            ],
        ];
    }
}
