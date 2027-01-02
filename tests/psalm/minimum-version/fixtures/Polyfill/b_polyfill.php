<?php // the function that a_calls.php calls

namespace MinimumVersion\Polyfill;

function wp_date(string $format): string
{
    return gmdate($format);
}
