<?php // Every meta key can be read and written as a property of WP_Post and WP_User

namespace MagicProperties\ServedByGetOfPostAndUser;

use function Psalm\Testing\assertType;

function has_video( \WP_Post $post, \WP_User $user ): bool {
	return '' !== $post->video_url && '' !== $user->phone;
}

// WordPress adds properties to menu items, which are posts
function open_in_new_tab( \WP_Post $item, \WP_User $user ): void {
	$item->target = '_blank';
	$user->phone = '';
}

// the documented properties and the methods stay checked
function documented( \WP_Post $post, \WP_User $user ): void {
	$template = $post->page_template;
	$first_name = $user->first_name;
	assertType( 'string', $template );
	assertType( 'string', $first_name );

	$post->post_title = []; // error: InvalidPropertyAssignmentValue "post_title"
	$post->page_template = []; // error: InvalidPropertyAssignmentValue "page_template"
	$user->first_name = []; // error: InvalidPropertyAssignmentValue "first_name"
	$post->to_aray(); // error: UndefinedMethod "WP_Post::to_aray"
}
