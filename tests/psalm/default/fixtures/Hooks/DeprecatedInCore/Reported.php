<?php // A hook that WordPress deprecated is reported with its replacement

namespace Hooks\DeprecatedInCore\Reported;

// the replacements are named in comments only, which do not use them
add_filter( 'allowed_block_types', '__return_true' ); // error: DeprecatedHook "Hook "allowed_block_types" is deprecated, use "allowed_block_types_all""
add_action( 'edit_tag_form_fields', function (): void {} ); // error: DeprecatedHook "Hook "edit_tag_form_fields" is deprecated, use "{$taxonomy}_edit_form_fields""
add_action( 'wpmu_new_blog', function (): void {} ); // error: DeprecatedHook "Hook "wpmu_new_blog" is deprecated, use "wp_initialize_site""

// a plugin that fires the hook itself
echo apply_filters( 'htmledit_pre', 'text' ); // error: DeprecatedHook "Hook "htmledit_pre" is deprecated, use "format_for_editor""
