<?php // WordPress reads these keys of the arguments, next to the ones of the stubs

namespace Overrides\ArrayKeys;

final class Widget extends \WP_Widget {
	public function __construct() {
		parent::__construct( 'recent', 'Recent', [ 'classname' => 'recent', 'customize_selective_refresh' => true ] );
		parent::__construct( 'recent', 'Recent', [ 'customize_selective_refresh' => true, 'clasname' => 'recent' ] ); // error: InvalidArgument "extra key 'clasname'"
		parent::__construct( 'recent', 'Recent', [ 'customize_selective_refresh' => 'yes' ] ); // error: InvalidArgument "offset 'customize_selective_refresh' expects bool"
	}
}

// a subclass without its own types takes the added keys of its parent
final class CustomUpgrader extends \Plugin_Upgrader {
	/** @param string $package */
	#[\Override]
	public function install( $package, $args = [] ) {
		return parent::install( $package, $args );
	}
}

function custom_install( CustomUpgrader $upgrader ): void {
	$upgrader->install( 'plugin.zip', [ 'overwrite_package' => true ] );
}

function install( \Plugin_Upgrader $upgrader ): void {
	$upgrader->install( 'plugin.zip', [ 'clear_update_cache' => true, 'overwrite_package' => true ] );
	$upgrader->install( 'plugin.zip', [ 'overwrite_package' => true, 'overwrite_packge' => true ] ); // error: InvalidArgument "extra key 'overwrite_packge'"
	$upgrader->install( 'plugin.zip', [ 'overwrite_package' => 'yes' ] ); // error: InvalidArgument "offset 'overwrite_package' expects bool"
}

register_post_type( 'book', [ 'public' => true, 'menu_position' => 5 ] );
register_post_type( 'movie', [ 'menu_position' => null ] );
register_post_type( 'song', [ 'menu_position' => 5, 'menu_positon' => 5 ] ); // error: InvalidArgument "extra key 'menu_positon'"
register_post_type( 'game', [ 'menu_position' => 'top' ] ); // error: InvalidArgument "offset 'menu_position' expects int|null"

wp_editor( '', 'bio', [ 'textarea_rows' => 5, 'editor_height' => 300 ] );
wp_editor( '', 'notes', [ 'editor_height' => '300' ] );
wp_editor( '', 'intro', [ 'editor_height' => 300, 'editor_heigth' => 300 ] ); // error: InvalidArgument "extra key 'editor_heigth'"
wp_editor( '', 'outro', [ 'editor_height' => 'tall' ] ); // error: InvalidArgument "offset 'editor_height' expects int|numeric-string"

wp_remote_get( 'https://example.com', [ 'timeout' => 5, 'sslverify' => apply_filters( 'https_local_ssl_verify', false ) ] );
wp_remote_post( 'https://example.com', [ 'sslverify' => apply_filters( 'https_local_ssl_verify', false ) ] );
wp_remote_get( 'https://example.com', [ 'sslverify' => false, 'sslverfy' => false ] ); // error: InvalidArgument "extra key 'sslverfy'"
wp_remote_post( 'https://example.com', [ 'sslverify' => [] ] ); // error: InvalidArgument "offset 'sslverify' expects bool|string"
