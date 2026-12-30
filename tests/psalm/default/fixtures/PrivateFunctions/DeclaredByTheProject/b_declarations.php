<?php // the functions that a_calls.php calls

namespace {
    if (! function_exists('_wp_utf8_encode_fallback')) {
        function _wp_utf8_encode_fallback(string $iso_8859_1_text): string
        {
            return $iso_8859_1_text;
        }
    }

    \PrivateFunctions\DeclaredByTheProject\_get_cron_array();
}

namespace PrivateFunctions\DeclaredByTheProject {
    function _get_cron_array(): void {}
}
