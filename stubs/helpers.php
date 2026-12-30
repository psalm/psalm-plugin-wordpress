<?php

/**
 * Functions that helpers of a project often call.
 *
 * Psalm keeps the calls of a function apart only when nothing that it calls may store the value, and a stub without
 * @psalm-capabilities counts as storing. The callbacks of a filter may store it, but the plugin does not follow data
 * through hooks anyway. A function that stores its arguments itself, such as update_option(), must not get the
 * annotation: that would hide real issues.
 *
 * The file is separate because Stubs::getOwnFiles() loads it only with the default rememberPropertyAssignmentsAfterCall.
 */

/**
 * The declaration of overrides.php with @psalm-capabilities.
 *
 * @template TFilterValue
 * @param string $hook_name
 * @psalm-param TFilterValue $value
 * @return TFilterValue
 * @psalm-taint-specialize
 * @psalm-capabilities read-props|read-globals
 */
function apply_filters(string $hook_name, $value, ...$args) {}

/**
 * @param string $input_string
 * @param array $result
 * @param-out array<int|string, array|string> $result
 * @psalm-capabilities read-props|read-globals|write-refs
 */
function wp_parse_str($input_string, &$result) {}
