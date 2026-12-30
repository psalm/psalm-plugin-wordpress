<?php

class WP_CLI
{
    /**
     * @param string $name
     * @param callable|class-string|object $callable
     * @param array{
     *     before_invoke?: callable,
     *     after_invoke?: callable,
     *     shortdesc?: string,
     *     longdesc?: string,
     *     synopsis?: string|array<array-key, mixed>,
     *     when?: string,
     *     is_deferred?: bool
     * } $args
     * @return bool
     */
    public static function add_command(string $name, $callable, array $args = []) {}

    /**
     * @template TExit of bool|int
     * @param string|WP_Error|Exception|Throwable $message
     * @psalm-param TExit $exit
     * @return (
     *     TExit is true
     *     ? no-return
     *     : null
     * )
     */
    public static function error($message, $exit = true) {}
}
