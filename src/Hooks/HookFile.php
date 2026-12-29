<?php

namespace Psalm\WordPressPlugin\Hooks;

use Psalm\Exception\TypeParseTreeException;
use Psalm\Type;
use Psalm\Type\Union;

/**
 * A JSON file with hooks, as wp-hooks/generator writes it.
 */
final class HookFile
{
    public static function load(string $filepath): void
    {
        $data = json_decode((string) file_get_contents($filepath), true);
        if (! is_array($data) || ! is_array($data['hooks'] ?? null)) {
            throw new \RuntimeException(sprintf(
                'Invalid hook file "%s": %s',
                $filepath,
                json_last_error() === JSON_ERROR_NONE ? 'it has no list of "hooks"' : json_last_error_msg(),
            ));
        }

        /**
         * @var list<array{
         *     args: int<0, max>,
         *     name: string,
         *     aliases?: list<string>,
         *     file: string,
         *     type: 'action'|'action_reference'|'action_deprecated'|'filter'|'filter_reference'|'filter_deprecated',
         *     doc: array{
         *         description: string,
         *         long_description: string,
         *         long_description_html: string,
         *         tags: list<array{ name: string, content: string, types?: list<string>}>
         *     }
         * }>
         */
        $hooks = $data['hooks'];

        foreach ($hooks as $i => $hook) {
            if (! isset($hook['name'], $hook['type'], $hook['args'], $hook['doc']['tags'])) {
                throw new \RuntimeException(sprintf('Invalid hook file "%s": hooks[%s] needs "name", "type", "args" and "doc" with "tags"', $filepath, $i));
            }

            $params = array_filter($hook['doc']['tags'], function ($tag) {
                return $tag['name'] === 'param';
            });

            $params = array_map(function (array $param): array {
                if (isset($param['types']) && $param['types'] !== [ 'array' ]) {
                    return $param;
                }

                if (substr_count($param['content'], '{') !== 1) {
                    // Unable to parse nested array style PHPDoc.
                    return $param;
                }

                // ? after variable name is kept, to mark it optional
                // sometimes a hyphen is used in the "variable" here, e.g. "$update-supported"
                $found = preg_match_all('/@type\s+([^ ]+)\s+\$([\w-]+\??)/', $param['content'], $matches, PREG_SET_ORDER);
                if (! $found) {
                    return $param;
                }

                $array_properties = [];
                foreach ($matches as $match) {
                    // use as property as key to avoid setting the same property twice in case it is incorrectly set twice.
                    $array_properties[ $match[2] ] = $match[2] . ': ' . $match[1];
                }

                $array_string = 'array{ ' . implode(', ', $array_properties) . ' }';
                $param['types'] = [ $array_string ];
                return $param;
            }, $params);

            // a param without a type, which can happen with invalid phpdoc, leaves a gap: it is mixed.
            $types = array_filter(array_map(static fn(array $param): array => $param['types'] ?? [], array_values($params)));

            $types = array_map(function ($type): string {
                natcasesort($type);
                return implode('|', $type);
            }, $types);

            // not all types are documented, assume "mixed" for undocumented.
            if (count($types) < $hook['args']) {
                $fill_types = array_fill(0, $hook['args'], 'mixed');
                $types = $types + $fill_types;
                ksort($types);
            }

            $parsed_types = array_map(static function (string $type): Union {
                try {
                    return Type::parseString($type);
                } catch (TypeParseTreeException) {
                    return Type::getMixed();
                }
            }, $types);

            $hook_type = str_starts_with($hook['type'], 'action') ? 'action' : 'filter';
            // hook files of wp-hooks/generator before 1.0 have the "_deprecated" kinds.
            $is_deprecated = str_ends_with($hook['type'], '_deprecated') || in_array('deprecated', array_column($hook['doc']['tags'], 'name'), true);
            // do_action_ref_array() takes one argument after the name. The core passes three for "requests-{$hook}" and
            // documents these, but the callback gets the elements of the first one.
            $has_unknown_args = str_ends_with($hook['type'], '_reference') && $hook['args'] !== 1;
            if ($has_unknown_args) {
                $parsed_types = [];
            }

            HookRegistry::register($hook['name'], $parsed_types, $hook_type, $is_deprecated, $has_unknown_args);

            if (isset($hook['aliases'])) {
                foreach ($hook['aliases'] as $alias_name) {
                    HookRegistry::register($alias_name, $parsed_types, $hook_type, $is_deprecated, $has_unknown_args);
                }
            }
        }
    }
}
