<?php // a call of a function that WordPress marks with "@access private" is reported

namespace PrivateFunctions\Calls;

_get_cron_array(); // error: PrivateWordPressFunction "The function _get_cron_array() is private to WordPress and may change without notice"
\wp_get_mu_plugins(); // error: PrivateWordPressFunction "The function wp_get_mu_plugins() is private"

/** @psalm-suppress PrivateWordPressFunction */
_get_cron_array();
