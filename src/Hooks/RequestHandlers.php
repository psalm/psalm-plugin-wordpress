<?php

namespace Psalm\WordPressPlugin\Hooks;

use Psalm\Codebase;
use Psalm\WordPressPlugin\Issue\MissingCapabilityCheck;
use Psalm\WordPressPlugin\Issue\MissingNonceCheck;

/**
 * The callbacks of `wp_ajax_*` and `admin_post_*`.
 *
 * @internal
 */
final class RequestHandlers
{
    /**
     * By name or pattern. True needs no check, null is unknown. The bool says whether the code may look at the user before
     * it adds the callback.
     *
     * @var array<string, list<array{ProjectFunction|true|null, bool}>>
     */
    private static array $callbacks = [];

    /** @var array<string, true> the keys of the callbacks for visitors who are not logged in */
    private static array $public = [];

    public static function add(string $hook_name, ProjectFunction|true|null $callback, bool $is_for_some_users): void
    {
        $name = str_replace('_nopriv', '', $hook_name, $count);
        // a wrapper that adds any callback to any hook says nothing about the other ones
        if ($callback === null && preg_match('/^(wp_ajax|admin_post)_*$/', HookName::replaceVariables($name, '')) === 1) {
            return;
        }

        if ($count > 0 && $callback instanceof ProjectFunction) {
            self::$public[$callback->getKey()] = true;
        }

        // public on purpose: anyone can send the request, so nobody has to trick a user into it
        self::$callbacks[$name][] = [ $count > 0 ? true : $callback, $is_for_some_users ];
    }

    /**
     * The callbacks that change data without a check of a nonce or of the user. Forgets the collected ones.
     *
     * @return array<class-string, array<string, string>> the hooks by issue, and by the key of the callback
     */
    public static function takeUnchecked(Codebase $codebase): array
    {
        $reader = new RequestHandlerReader($codebase);
        $unchecked = [];
        foreach (array_keys(self::$callbacks) as $hook_name) {
            // To dismiss a notice changes nothing that matters. The variable of `wp_ajax_{$name}` can start with "nopriv_".
            // A hook that the code fires by its name is no request.
            if (preg_match('/^(wp_ajax|admin_post)_(?!{|.*(dismiss|notice))/i', $hook_name) === 1 && ! HookRegistry::has($hook_name)) {
                foreach ([ MissingNonceCheck::class, MissingCapabilityCheck::class ] as $issue) {
                    $unchecked[$issue] = ($unchecked[$issue] ?? []) + self::findUnchecked($reader, $hook_name, $issue);
                }
            }
        }

        self::$callbacks = self::$public = [];

        return $unchecked;
    }

    /**
     * @param MissingNonceCheck::class|MissingCapabilityCheck::class $issue
     * @return array<string, string>
     */
    private static function findUnchecked(RequestHandlerReader $reader, string $hook_name, string $issue): array
    {
        $unchecked = [];
        foreach ([ $hook_name => self::$callbacks[$hook_name] ] + self::$callbacks as $name => $callbacks) {
            // another name counts if it is a pattern that can be this hook
            if ($name !== $hook_name && ($unchecked === [] || ! str_contains($name, '{$') || ! fnmatch(HookName::replaceVariables($name, '*'), $hook_name))) {
                continue;
            }

            foreach ($callbacks as [ $callback, $is_for_some_users ]) {
                // the check of one callback is enough for all of the hook, and an unknown one may have it
                if (($is_for_some_users && $issue === MissingCapabilityCheck::class)
                    || ! $callback instanceof ProjectFunction
                    || ($writes = $reader->writesData($callback, $hook_name, $issue)) === null) {
                    return [];
                }

                if ($writes && $name === $hook_name && ! isset(self::$public[$callback->getKey()])) {
                    $unchecked[$callback->getKey()] = $hook_name;
                }
            }
        }

        return $unchecked;
    }
}
