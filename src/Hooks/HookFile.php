<?php

namespace Psalm\WordPressPlugin\Hooks;

use Psalm\Exception\TypeParseTreeException;
use Psalm\Type;
use Psalm\Type\Union;

/**
 * A JSON file with hooks, as wp-hooks/generator writes it.
 *
 * @internal
 *
 * @psalm-type Tag = array{name: string, content: string, types?: list<string>}
 */
final class HookFile
{
    /**
     * Registers the hooks of the file.
     */
    public static function load(string $path): void
    {
        $data = json_decode((string) file_get_contents($path), true);
        if (! is_array($data) || ! is_array($data['hooks'] ?? null)) {
            throw new \RuntimeException(sprintf(
                'Invalid hook file "%s": %s',
                $path,
                json_last_error() === JSON_ERROR_NONE ? 'it has no list of "hooks"' : json_last_error_msg(),
            ));
        }

        /**
         * @var list<array{
         *     args: int<0, max>,
         *     name: string,
         *     aliases?: list<string>,
         *     type: 'action'|'action_reference'|'action_deprecated'|'filter'|'filter_reference'|'filter_deprecated',
         *     doc: array{tags: list<Tag>}
         * }>
         */
        $hooks = $data['hooks'];

        foreach ($hooks as $i => $hook) {
            if (! isset($hook['name'], $hook['type'], $hook['args'], $hook['doc']['tags'])) {
                throw new \RuntimeException(sprintf('Invalid hook file "%s": hooks[%s] needs "name", "type", "args" and "doc" with "tags"', $path, $i));
            }

            $kind = str_starts_with($hook['type'], 'action') ? HookKind::Action : HookKind::Filter;
            // hook files of wp-hooks/generator before 1.0 have the "_deprecated" kinds.
            $is_deprecated = str_ends_with($hook['type'], '_deprecated') || in_array('deprecated', array_column($hook['doc']['tags'], 'name'), true);
            // do_action_ref_array() takes one argument after the name. The core passes three for "requests-{$hook}" and
            // documents these, but the callback gets the elements of the first one.
            $has_unknown_args = str_ends_with($hook['type'], '_reference') && $hook['args'] !== 1;
            $types = $has_unknown_args ? [] : self::getArgumentTypes($hook['doc']['tags'], $hook['args']);
            // the filters of the core pass only references to $this, which do not reach the callback.
            $passes_references = $hook['type'] === 'action_reference';

            foreach ([ $hook['name'], ...$hook['aliases'] ?? [] ] as $name) {
                HookRegistry::register($name, $kind, $types, $is_deprecated, $has_unknown_args, $passes_references);
            }
        }
    }

    /**
     * The version that added each hook of a file of wp-hooks/wordpress-core, such as "6.5".
     *
     * @return array<string, string>
     */
    public static function getVersions(string $path): array
    {
        /** @var array{hooks: list<array{name: string, aliases?: list<string>, doc: array{tags: list<Tag>}}>} $data */
        $data = json_decode((string) file_get_contents($path), true);
        $versions = [];
        foreach ($data['hooks'] as $hook) {
            // the first tag, the others tell about the arguments
            $since = array_column(array_reverse($hook['doc']['tags']), 'content', 'name')['since'] ?? '';
            if (preg_match('/\d+\.\d/', $since, $match) === 1) {
                $versions += array_fill_keys([ $hook['name'], ...$hook['aliases'] ?? [] ], $match[0]);
            }
        }

        return $versions;
    }

    /**
     * @param list<Tag> $tags
     * @param int<0, max> $count
     * @return array<int<0, max>, Union>
     */
    private static function getArgumentTypes(array $tags, int $count): array
    {
        $types = [];
        $params = array_filter($tags, static fn(array $tag): bool => $tag['name'] === 'param');
        foreach (array_values($params) as $position => $param) {
            $param_types = self::getParamTypes($param);
            // a param without a type, which can happen with invalid phpdoc, leaves a gap: it is mixed.
            if ($param_types === []) {
                continue;
            }

            natcasesort($param_types);
            try {
                $types[$position] = Type::parseString(implode('|', $param_types));
            } catch (TypeParseTreeException) {
                $types[$position] = Type::getMixed();
            }
        }

        // not all types are documented, assume "mixed" for undocumented.
        if (count($types) < $count) {
            $types += array_fill(0, $count, Type::getMixed());
            ksort($types);
        }

        return $types;
    }

    /**
     * @param Tag $param
     * @return list<string>
     */
    private static function getParamTypes(array $param): array
    {
        $types = $param['types'] ?? [ 'array' ];
        // Unable to parse nested array style PHPDoc.
        if ($types !== [ 'array' ] || substr_count($param['content'], '{') !== 1) {
            return $param['types'] ?? [];
        }

        // ? after variable name is kept, to mark it optional
        // sometimes a hyphen is used in the "variable" here, e.g. "$update-supported"
        preg_match_all('/@type\s+([^ ]+)\s+\$([\w-]+\??)/', $param['content'], $matches, PREG_SET_ORDER);
        $properties = [];
        foreach ($matches as [ , $type, $name ]) {
            // use as property as key to avoid setting the same property twice in case it is incorrectly set twice.
            $properties[$name] = $name . ': ' . $type;
        }

        return $properties === [] ? $param['types'] ?? [] : [ 'array{ ' . implode(', ', $properties) . ' }' ];
    }
}
