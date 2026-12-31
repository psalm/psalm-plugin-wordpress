<?php // Removing the callback of somebody else from a deprecated hook is not reported

namespace Hooks\DeprecatedInCore\Removed;

remove_filter( 'image_save_pre', '__return_false' );
remove_action( 'private_to_published', '__return_false' );
remove_all_filters( 'whitelist_options' );
remove_all_actions( 'dbx_post_advanced' );
