<?php

/**
 * The WordPress 7 stubs' `@property` tags would seal the class, and plugins add their own table properties to $wpdb.
 *
 * @psalm-no-seal-properties
 */
class wpdb
{
    /**
     * @param string $query
     * @param array<scalar|null>|scalar|null ...$args
     * @return string|null
     * @psalm-ignore-nullable-return
     * @psalm-taint-specialize
     * @psalm-flow ($query) -> return
     */
    public function prepare($query, ...$args) {}

    /**
     * Null only when the query is empty, the output mode is unknown, or the database is not connected.
     *
     * @param string|null $query
     * @param 'OBJECT'|'OBJECT_K'|'ARRAY_A'|'ARRAY_N' $output
     * @return (
     *     $query is non-falsy-string
     *         ? (
     *             $output is 'OBJECT'
     *                 ? list<stdClass>|null
     *                 : (
     *                     $output is 'OBJECT_K'
     *                         ? array<array-key, stdClass>
     *                         : (
     *                             $output is 'ARRAY_A'
     *                                 ? list<array<array-key, mixed>>
     *                                 : (
     *                                     $output is 'ARRAY_N'
     *                                         ? list<list<mixed>>
     *                                         : null
     *                                 )
     *                         )
     *                 )
     *         )
     *         : null
     * )
     * @psalm-ignore-nullable-return
     */
    public function get_results($query = null, $output = OBJECT) {}

    /**
     * @param string $text
     * @return string
     * @psalm-taint-specialize
     * @psalm-flow ($text) -> return
     */
    public function esc_like($text) {}
}
