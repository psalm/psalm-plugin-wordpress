<?php // a file that has the name of the method in quotes checks it

namespace MinimumVersion\MethodCheck;

function check(\WP_Error $error): bool
{
    $error->get_all_error_data(); // error: RequiresNewerWordPress "The method WP_Error::get_all_error_data() needs WordPress 5.6"

    return method_exists($error, 'has_errors') ? $error->has_errors() : $error->get_error_codes() !== []; // error: RedundantCondition
}

if (is_callable('WP_Post_Type::reset_default_labels')) {
    \WP_Post_Type::reset_default_labels();
}
