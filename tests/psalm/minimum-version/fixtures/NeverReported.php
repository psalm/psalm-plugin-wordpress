<?php // functions that are newer by their "@since", but fine in older versions

namespace MinimumVersion\NeverReported;

// WordPress before 6.1 does not load the files that use it
echo '<div ' . get_block_wrapper_attributes() . '></div>';
wp_is_json_media_type('application/json'); // error: RequiresNewerWordPress "needs WordPress 5.6"

// these are older than 6.3, their first "@since"
function render(\WP_Block $block): void
{
    block_core_comment_template_render_comments([], $block);
    render_block_core_pattern([]);
    render_block_core_post_template([], '', $block);
    render_block_core_post_title([], '', $block);
    render_block_core_search([]);
    wp_get_development_mode(); // error: RequiresNewerWordPress "needs WordPress 6.3"
}
