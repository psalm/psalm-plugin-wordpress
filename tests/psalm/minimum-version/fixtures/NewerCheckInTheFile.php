<?php // a file that checks for something newer needs a newer version anyway

namespace MinimumVersion\NewerCheckInTheFile;

if (! function_exists('wp_get_wp_version')) { // since 6.7
    return;
}

get_block_bindings_source('shop/price'); // since 6.5
wp_unique_id_from_values(['price' => 1]); // error: RequiresNewerWordPress "needs WordPress 6.8"
