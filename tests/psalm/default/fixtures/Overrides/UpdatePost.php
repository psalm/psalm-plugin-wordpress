<?php // wp_update_post() takes an object too, and the keys of an array are still checked

namespace Overrides\UpdatePost;

function update( \WP_Post $post, \stdClass $row ): void {
	wp_update_post( $post );
	wp_update_post( $row );
}

wp_update_post( [ 'ID' => 5, 'post_title' => 'About' ] );
wp_update_post( [ 'id' => 5 ] ); // error: InvalidArgument "Argument 1 of wp_update_post"
wp_update_post( new \DateTime() ); // error: InvalidArgument "Argument 1 of wp_update_post"
wp_update_post( 5 ); // error: InvalidArgument "Argument 1 of wp_update_post"
