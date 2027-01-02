<?php // WordPress before 6.1 does not load the files that use get_block_wrapper_attributes()

namespace MinimumVersion\BlockWrapperAttributes;

echo '<div ' . get_block_wrapper_attributes() . '></div>';
wp_is_json_media_type('application/json'); // error: RequiresNewerWordPress "needs WordPress 5.6"
