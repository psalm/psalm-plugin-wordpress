<?php

namespace PsalmWordPress\Tests;

use Psalm\Tests\Traits\ValidCodeAnalysisTestTrait;

class MagicPropertiesTest extends BaseTestCase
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
            'a property served by WP_List_Table::__get()' => [
                <<<'EOD'
				<?php
				function has_actions( WP_List_Table $table ): bool {
					return array() !== $table->_actions;
				}

				function reset_actions( WP_List_Table $table ): void {
					$table->_actions = array();
				}
				EOD,
            ],
            'a property served by WP_Object_Cache::__get()' => [
                <<<'EOD'
				<?php
				function has_cache( WP_Object_Cache $cache ): bool {
					return array() !== $cache->cache;
				}

				function reset_cache( WP_Object_Cache $cache ): void {
					$cache->cache = array();
				}
				EOD,
            ],
        ];
    }
}
