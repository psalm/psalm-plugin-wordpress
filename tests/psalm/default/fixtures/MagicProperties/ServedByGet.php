<?php // Properties that WordPress serves through __get() can be read and written

namespace MagicProperties\ServedByGet;

// a plugin registers its own table on $wpdb
function has_table( \wpdb $wpdb ): bool {
	return '' !== $wpdb->shop_orders;
}

function register_table( \wpdb $wpdb ): void {
	$wpdb->shop_orders = $wpdb->prefix . 'shop_orders';
}

// a property served by WP_List_Table::__get()
function has_actions( \WP_List_Table $table ): bool {
	return array() !== $table->_actions;
}

function reset_actions( \WP_List_Table $table ): void {
	$table->_actions = array();
}

// a property served by WP_Object_Cache::__get()
function has_cache( \WP_Object_Cache $cache ): bool {
	return array() !== $cache->cache;
}

function reset_cache( \WP_Object_Cache $cache ): void {
	$cache->cache = array();
}
