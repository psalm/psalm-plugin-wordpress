<?php // The database returns numbers as strings, and WordPress casts them

namespace Overrides\NumericStrings;

/** @param numeric-string $id */
function ids( string $id ): void {
	switch_to_blog( $id );
	get_blog_option( $id, 'home' );
	add_post_meta( $id, 'price', 5 );
	get_post_meta( $id, 'price', true );
	update_post_meta( $id, 'price', 5 );
	delete_post_meta( $id, 'price' );
	get_post_type( $id );
	get_post_status( $id );
	get_permalink( $id );
	get_the_title( $id );
	wp_delete_post( $id );
	get_term( $id );
	get_comment_link( $id );
	wp_get_attachment_image( $id );
	wp_get_attachment_image_src( $id );
	wp_get_attachment_image_url( $id );
	wp_get_attachment_url( $id );
	wp_update_nav_menu_item( $id, $id );
}

/** @param numeric-string|'' $author as WP_Post::$post_author since the stubs of WordPress 7 */
function authors( string $author ): void {
	get_userdata( $author );
	get_the_author_meta( 'display_name', $author );
	get_author_posts_url( $author );
	get_user_meta( $author, 'phone', true );
	update_user_meta( $author, 'phone', '1' );
	count_user_posts( $author );
}

/** @param numeric-string $number */
function numbers( string $number ): void {
	get_avatar( 'jane@example.com', '80' );
	get_year_link( $number );
	get_month_link( $number, $number );
	date_i18n( 'Y', $number );
	human_time_diff( $number, $number );
	number_format_i18n( $number );
	number_format_i18n( '12.5' );
}

// a row of $wpdb->get_results()
function rows( \stdClass $post ): void {
	get_post_status( $post );
	get_post_type( $post );
	get_the_title( $post );
}

switch_to_blog( null );
get_blog_option( null, 'home' );

// a string that may be numeric is hidden at the error level of the README
function strings( string $id, \wpdb $wpdb ): void {
	get_permalink( $id ); // error: ArgumentTypeCoercion "Argument 1 of get_permalink"
	get_author_posts_url( get_the_author_meta( 'ID' ) ); // error: ArgumentTypeCoercion "Argument 1 of get_author_posts_url"
	number_format_i18n( $wpdb->get_var( 'SELECT 1' ) ); // error: ArgumentTypeCoercion "Argument 1 of number_format_i18n", PossiblyNullArgument "Argument 1 of number_format_i18n"
}

switch_to_blog( 'abc' ); // error: InvalidArgument "Argument 1 of switch_to_blog"
get_permalink( 'about' ); // error: InvalidArgument "Argument 1 of get_permalink"
get_userdata( 'admin' ); // error: InvalidArgument "Argument 1 of get_userdata"
get_post_meta( [ 5 ], 'price' ); // error: InvalidArgument "Argument 1 of get_post_meta"
number_format_i18n( 'many' ); // error: InvalidArgument "Argument 1 of number_format_i18n"
