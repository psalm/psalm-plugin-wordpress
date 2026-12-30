<?php // a call of a function that WordPress marks with "@access private" is reported

namespace PrivateFunctions\Calls;

_get_cron_array(); // error: PrivateWordPressFunction "The function _get_cron_array() is private to WordPress and may change without notice"
\_wp_get_current_user(); // error: PrivateWordPressFunction "The function _wp_get_current_user() is private"

/** @psalm-suppress PrivateWordPressFunction */
_get_cron_array();
