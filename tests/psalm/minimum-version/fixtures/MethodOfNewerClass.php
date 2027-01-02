<?php // only methods of older classes are reported

namespace MinimumVersion\MethodOfNewerClass;

function add_image(\WP_HTML_Tag_Processor $tags, \wpdb $wpdb): void
{
    $tags->next_tag();
    $wpdb->quote_identifier('price'); // error: RequiresNewerWordPress "needs WordPress 6.2"
}

// the stubs have no version of this class, all its methods are of 5.6
function forget_passwords(\WP_Error $error): void
{
    \WP_Application_Passwords::delete_all_application_passwords(1);
    $error->merge_from(new \WP_Error()); // error: RequiresNewerWordPress "needs WordPress 5.6"
}
