<?php

namespace Psalm\WordPressPlugin;

use Composer\InstalledVersions;
use phpDocumentor;
use PhpParser;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\Cast;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\PreDec;
use PhpParser\Node\Expr\PreInc;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\MagicConst;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Echo_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\UseItem;
use Psalm;
use Psalm\Codebase;
use Psalm\CodeLocation;
use Psalm\Config;
use Psalm\Context;
use Psalm\Exception\TypeParseTreeException;
use Psalm\Internal\Analyzer\Statements\Expression\ExpressionIdentifier;
use Psalm\Internal\Analyzer\Statements\Expression\Fetch\ConstFetchAnalyzer;
use Psalm\Internal\Analyzer\Statements\Expression\SimpleTypeInferer;
use Psalm\Internal\Provider\ReturnTypeProvider\ParseUrlReturnTypeProvider;
use Psalm\Issue\PluginIssue;
use Psalm\IssueBuffer;
use Psalm\Plugin\EventHandler\AfterEveryFunctionCallAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterEveryFunctionCallAnalysisEvent;
use Psalm\Plugin\EventHandler\Event\FunctionParamsProviderEvent;
use Psalm\Plugin\EventHandler\Event\FunctionReturnTypeProviderEvent;
use Psalm\Plugin\EventHandler\FunctionParamsProviderInterface;
use Psalm\Plugin\EventHandler\FunctionReturnTypeProviderInterface;
use Psalm\Plugin\PluginEntryPointInterface;
use Psalm\Plugin\RegistrationInterface;
use Psalm\StatementsSource;
use Psalm\Storage\FunctionLikeParameter;
use Psalm\Type;
use Psalm\Type\Atomic\TCallable;
use Psalm\Type\Atomic\TIntRange;
use Psalm\Type\Union;
use Psalm\WordPressPlugin\Handler\CallArgument;
use Psalm\WordPressPlugin\Handler\CoreIncludeHandler;
use Psalm\WordPressPlugin\Handler\HookCallback;
use Psalm\WordPressPlugin\Handler\ListPluckHandler;
use Psalm\WordPressPlugin\Handler\ParseArgsHandler;
use Psalm\WordPressPlugin\Handler\ShortcodeTaint;
use Psalm\WordPressPlugin\Handler\StubDocblockHandler;
use Psalm\WordPressPlugin\Handler\WpdbHandler;
use Psalm\WordPressPlugin\Handler\WpQueryHandler;
use SimpleXMLElement;

/**
 * minimum_invoke_args: null if some invocation may pass anything, types are the known ones then
 *
 * @psalm-type Hook = array{hook_type: ''|'action'|'filter', types: list<Union>, deprecated: bool, minimum_invoke_args: ?int<0, max>}
 */
final class Plugin implements
    AfterEveryFunctionCallAnalysisInterface,
    FunctionParamsProviderInterface,
    FunctionReturnTypeProviderInterface,
    PluginEntryPointInterface
{
    /**
     * @var bool
     */
    public static $requireAllParams = false;

    /** Stub files of the packages that are loaded only when installed. */
    private const OPTIONAL_STUBS = [
        'php-stubs/wordpress-tests-stubs' => [ 'wordpress-tests-stubs.php' ],
        'php-stubs/woocommerce-stubs' => [ 'woocommerce-stubs.php', 'woocommerce-packages-stubs.php' ],
        'php-stubs/acf-pro-stubs' => [ 'acf-pro-stubs.php' ],
    ];

    /**
     * @var array<string, Hook>
     */
    public static $hooks = [];

    /** @var array<string, true> names of hooks a variable probably holds, without a kind */
    public static array $guesses = [];

    #[\Override]
    public function __invoke(RegistrationInterface $registration, ?\SimpleXMLElement $config = null): void
    {
        // e.g. psalm-plugin added the new class name next to the old one with options
        if ($config === null && self::hasEntryWithOptions()) {
            return;
        }

        static::$hooks = [];
        static::$guesses = [];

        $registration->registerHooksFromClass(static::class);
        // Psalm takes only loaded classes
        class_exists(Handler\HookCollector::class);
        $registration->registerHooksFromClass(Handler\HookCollector::class);

        // if all possible params of an apply_filters should be required.
        static::$requireAllParams = isset($config->requireAllParams) && self::getBool('requireAllParams', $config->requireAllParams['value']);

        // the stubs included in this plugin are loaded by default.
        if (! isset($config->useDefaultStubs) || self::getBool('useDefaultStubs', $config->useDefaultStubs['value'])) {
            $vendor_stubs = self::getVendorStubFiles();
            array_map(
                [ $registration, 'addStubFile' ],
                [
                    ...$vendor_stubs,
                    __DIR__ . '/stubs/globals.php',
                    __DIR__ . '/stubs/overrides.php',
                    // last: it replaces the declarations of wordpress-stubs
                    __DIR__ . '/stubs/taint.php',
                ],
            );

            StubDocblockHandler::$stubFiles = array_fill_keys($vendor_stubs, true);
            $registration->registerHooksFromClass(StubDocblockHandler::class);
            class_exists(CoreIncludeHandler::class); // registration does not autoload
            $registration->registerHooksFromClass(CoreIncludeHandler::class);
            // only what WordPress sets before it loads must-use plugins
            Config::getInstance()->globals += [
                '$table_prefix' => 'string',
                '$wp_filter' => 'array<string, WP_Hook>',
                '$wp_version' => 'string',
                '$wpdb' => 'wpdb',
            ];
            class_exists(WpdbHandler::class); // registration does not autoload
            $registration->registerHooksFromClass(WpdbHandler::class);

            // needs the escapes of the stubs; registerHooksFromClass() doesn't autoload
            class_exists(ShortcodeTaint::class);
            $registration->registerHooksFromClass(ShortcodeTaint::class);

            foreach ([ ListPluckHandler::class, ParseArgsHandler::class, WpQueryHandler::class ] as $handler) {
                class_exists($handler);
                $registration->registerHooksFromClass($handler);
            }
        }

        // the hooks included in this plugin are loaded by default.
        if (! isset($config->useDefaultHooks) || self::getBool('useDefaultHooks', $config->useDefaultHooks['value'])) {
            $wp_hooks_data_dir = self::getPackageDir('wp-hooks/wordpress-core') . '/hooks';

            static::loadHooksFromFile($wp_hooks_data_dir . '/actions.json');
            static::loadHooksFromFile($wp_hooks_data_dir . '/filters.json');
        }

        if (! empty($config->hooks)) {
            $hooks = [];

            $psalm_config = Config::getInstance();
            if ($psalm_config->resolve_from_config_file) {
                $base_dir = $psalm_config->base_dir;
            } else {
                $base_dir = getcwd();
            }

            foreach ($config->hooks as $hook_data) {
                foreach ($hook_data as $type => $data) {
                    if ($type === 'file') {
                        // this is a SimpleXmlElement, therefore we need to cast it to string!
                        $file = (string) $data['name'];
                        if ($file[0] !== '/') {
                            $file = $base_dir . '/' . $file;
                        }

                        if (! is_file($file)) {
                            throw new \BadMethodCallException(
                                sprintf('Hook file "%s" does not exist', $file),
                            );
                        }

                        // File as key, to avoid loading the same hooks multiple times.
                        $hooks[ $file ] = $file;
                    } elseif ($type === 'directory') {
                        $directory = rtrim((string) $data['name'], '/');
                        if ($directory[0] !== '/') {
                            $directory = $base_dir . '/' . $directory;
                        }

                        if (! is_dir($directory)) {
                            throw new \BadMethodCallException(
                                sprintf('Hook directory "%s" does not exist', $directory),
                            );
                        }

                        $directories = [ $directory ];
                        if (isset($data['recursive']) && self::getBool('recursive', $data['recursive'])) {
                            $sub_directories = glob($directory . '/*', GLOB_ONLYDIR);
                            if ($sub_directories !== false) {
                                $directories = array_merge($sub_directories, $directories);
                            }
                        }

                        foreach ($directories as $directory) {
                            foreach ([ 'actions', 'filters', 'hooks' ] as $file_name) {
                                $file_path = $directory . '/' . $file_name . '.json';
                                if (is_file($file_path)) {
                                    $hooks[ $file_path ] = $file_path;
                                }
                            }
                        }
                    }
                }
            }

            foreach ($hooks as $file) {
                static::loadHooksFromFile($file);
            }
        }
    }

    /**
     * Whether the config of Psalm has options for this plugin, under any of its names.
     */
    private static function hasEntryWithOptions(): bool
    {
        foreach (Config::getInstance()->getPluginClasses() as ['class' => $class, 'config' => $options]) {
            // is_a() could autoload the other name from another installation
            if ($options !== null && in_array(strtolower(ltrim($class, '\\')), [ 'psalm\wordpressplugin\plugin', 'psalmwordpress\plugin' ], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param ?\SimpleXMLElement $value the attribute with the value, null if it is missing
     */
    private static function getBool(string $option, ?\SimpleXMLElement $value): bool
    {
        return match ((string) $value) {
            'true' => true,
            'false' => false,
            default => throw new \RuntimeException(sprintf(
                'The value of "%s" in the config of the WordPress plugin must be "true" or "false", %s given',
                $option,
                $value === null ? 'no "value" attribute' : '"' . (string) $value . '"',
            )),
        };
    }

    /**
     * The directory of an installed Composer package, wherever the vendor directory is.
     */
    private static function getPackageDir(string $package): string
    {
        return self::findPackageDir($package)
            ?? throw new \RuntimeException(sprintf('The directory of the package "%s" was not found', $package));
    }

    /**
     * Like getPackageDir(), but null when the package is not installed.
     */
    private static function findPackageDir(string $package): ?string
    {
        // The autoloader of psalm.phar resolves this class to its own prefixed copy, a fatal error: load the real one.
        if (! class_exists(InstalledVersions::class, false)) {
            $class_file = Config::getInstance()->getComposerFilePathForClassLike(InstalledVersions::class);
            if (is_string($class_file)) {
                /** @psalm-suppress UnresolvableInclude the path is known only at runtime */
                require_once $class_file;
            }
        }

        $path = InstalledVersions::isInstalled($package) ? InstalledVersions::getInstallPath($package) : null;

        // Psalm installed outside of the project has its own packages: use those installed with this plugin.
        foreach (InstalledVersions::getAllRawData() as ['versions' => $packages]) {
            // Packagist has the plugin under its old name too
            $plugin = $packages['psalm/plugin-wordpress'] ?? $packages['humanmade/psalm-plugin-wordpress'] ?? [];
            $plugin_path = $plugin['install_path'] ?? null;
            if ($plugin_path !== null && realpath($plugin_path) === __DIR__) {
                $path = $packages[$package]['install_path'] ?? null;
                break;
            }
        }

        $directory = $path === null ? false : realpath($path);

        return $directory === false ? null : $directory;
    }

    /**
     * @return list<string> paths in the form Psalm reports issues of these files with
     */
    private static function getVendorStubFiles(): array
    {
        $wp_cli = self::getPackageDir('php-stubs/wp-cli-stubs') . DIRECTORY_SEPARATOR;
        $optional = [];
        foreach (self::OPTIONAL_STUBS as $package => $files) {
            $directory = self::findPackageDir($package);
            if ($directory === null) {
                continue;
            }

            foreach ($files as $file) {
                $optional[] = $directory . DIRECTORY_SEPARATOR . $file;
            }

            if ($package === 'php-stubs/wordpress-tests-stubs') {
                $optional[] = __DIR__ . '/stubs/test-library.php';
            }
        }

        return [
            self::getPackageDir('php-stubs/wordpress-stubs') . DIRECTORY_SEPARATOR . 'wordpress-stubs.php',
            self::getPackageDir('php-stubs/wordpress-globals') . DIRECTORY_SEPARATOR . 'wordpress-globals.php',
            $wp_cli . 'wp-cli-stubs.php',
            $wp_cli . 'wp-cli-commands-stubs.php',
            $wp_cli . 'wp-cli-i18n-stubs.php',
            $wp_cli . 'wp-cli-tools-stubs.php',
            ...$optional,
        ];
    }

    protected static function loadHooksFromFile(string $filepath): void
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

            static::registerHook($hook['name'], $parsed_types, $hook_type, $is_deprecated, $has_unknown_args);

            if (isset($hook['aliases'])) {
                foreach ($hook['aliases'] as $alias_name) {
                    static::registerHook($alias_name, $parsed_types, $hook_type, $is_deprecated, $has_unknown_args);
                }
            }
        }
    }

    public static function getDynamicHookName(object $arg): ?string
    {
        $hook_name = self::getHookNamePattern($arg);

        // "{$hook}" of one file says nothing about "{$hook}" of another one: without a literal part the name is unknown.
        return $hook_name !== null && trim((string) preg_replace('/{(?:[^{}]+|(?R))*+}/', '', $hook_name), '_') !== ''
            ? $hook_name
            : null;
    }

    private static function getHookNamePattern(object $arg): ?string
    {
        // variable or 'foo' . $bar variable hook name
        // "foo_{$my_var}_bar" is the wp-hooks-generator style, we need to mimic.
        if ($arg instanceof Variable) {
            return is_string($arg->name) ? '{$' . $arg->name . '}' : null;
        }

        if ($arg instanceof PhpParser\Node\Scalar\InterpolatedString) {
            $hook_name = '';
            foreach ($arg->parts as $part) {
                $resolved_part = self::getHookNamePattern($part);
                if ($resolved_part === null) {
                    return null;
                }

                $hook_name .= $resolved_part;
            }

            return $hook_name;
        }

        if ($arg instanceof PhpParser\Node\Expr\BinaryOp\Concat) {
            $hook_name = self::getHookNamePattern($arg->left);
            if (is_null($hook_name)) {
                return null;
            }

            $temp = self::getHookNamePattern($arg->right);
            if (is_null($temp)) {
                return null;
            }

            $hook_name .= $temp;

            return $hook_name;
        }

        if ($arg instanceof String_ || $arg instanceof PhpParser\Node\InterpolatedStringPart || $arg instanceof PhpParser\Node\Scalar\Int_) {
            return $arg->value;
        }

        if ($arg instanceof PhpParser\Node\Expr\StaticPropertyFetch) {
            // @todo the WP hooks generator doesn't support that yet and handling needs to be added for it there first
            // e.g. self::$foo
            return null;
        }

        if ($arg instanceof PhpParser\Node\Expr\StaticCall) {
            if (! $arg->name instanceof PhpParser\Node\Identifier) {
                return null;
            }

            // hook name with Foo:bar().
            if ($arg->class instanceof Name) {
                // @todo this can be handled here, however the WP hooks generator creates output that does not match the other format at all and needs to be fixed first
                return null;
            }

            // need to check recursively.
            $temp = self::getHookNamePattern($arg->class);
            if (is_null($temp)) {
                return null;
            }

            $append_method_call = '()';
            return rtrim($temp, '}') . '::' . $arg->name->toString() . $append_method_call . '}';
        }

        if ($arg instanceof PhpParser\Node\Expr\PropertyFetch || $arg instanceof PhpParser\Node\Expr\MethodCall) {
            if (! $arg->name instanceof PhpParser\Node\Identifier) {
                return null;
            }

            // need to check recursively.
            $temp = self::getHookNamePattern($arg->var);
            if (is_null($temp)) {
                return null;
            }

            $append_method_call = $arg instanceof PhpParser\Node\Expr\MethodCall ? '()' : '';

            return rtrim($temp, '}') . '->' . $arg->name->toString() . $append_method_call . '}';
        }

        if ($arg instanceof FuncCall) {
            // mostly relevant for add_action - can just assume any variable name without using the function name, since it's useless (e.g. basename, dirname,... are common ones).
            return '{$variable}';
        }

        if ($arg instanceof PhpParser\Node\Expr\ArrayDimFetch) {
            $key_hook_name = $arg->dim === null ? null : self::getHookNamePattern($arg->dim);
            if (is_null($key_hook_name)) {
                return null;
            }

            // need to check recursively.
            $temp = self::getHookNamePattern($arg->var);
            if (is_null($temp)) {
                return null;
            }

            if (str_starts_with($key_hook_name, '{')) {
                $key = trim($key_hook_name, '{}');
            } elseif (is_numeric($key_hook_name)) {
                $key = $key_hook_name;
            } else {
                $key = "'" . $key_hook_name . "'";
            }

            return rtrim($temp, '}') . '[' . $key . ']}';
        }

        // isn't actually supported by the wp-hooks-generator yet and will be handled as regular string there
        // just handle it generically here for the time being.
        if ($arg instanceof PhpParser\Node\Expr\ConstFetch || $arg instanceof PhpParser\Node\Expr\ClassConstFetch) {
            return '{$variable}';
        }

        if ($arg instanceof MagicConst) {
            return '{$' . $arg->getName() . '}';
        }

        // null: the name is unknown, the call is not checked.
        return null;
    }

    /**
     * @return Hook|null
     */
    public static function getDynamicHookData(string $hook_name, bool $is_action_not_filter = false): ?array
    {
        // fully dynamic hooks like {$tag} cannot be used here, as they would match many hooks
        // same for {$tag}_{$hello}.
        $normalized_hook_name = preg_replace('/{(?:[^{}]+|(?R))*+}/', '{$abc}', $hook_name);
        $hook_dynamic_removed = ltrim($normalized_hook_name, '_');
        if (empty($hook_dynamic_removed)) {
            return null;
        }

        // register dynamic actions - here we can use the static name from the add_action to register it
        // this ensures that add_action for those will give correct error (e.g. if the 4th argument is not 0 for ajax) and we don't need to ignore these.
        $all_hook_names = array_keys(static::$hooks);
        // dynamic hooks exist as some_{$variable}_text.
        $dynamic_hook_names = preg_grep('/{\$/', $all_hook_names);
        if ($dynamic_hook_names === false) {
            return null;
        }

        // normalize variable name length, to ensure longer variable names don't cause wrong sorting leading to incorrect replacements later on.
        $normalized_dynamic_hook_names = preg_replace('/{(?:[^{}]+|(?R))*+}/', '{$abc}', $dynamic_hook_names);

        $dynamic_hook_names = array_combine($dynamic_hook_names, $normalized_dynamic_hook_names);

        // sort descending from longest to shortest, to avoid shorter dynamic hooks accidentally matching.
        uasort($dynamic_hook_names, function (string $a, string $b) {
            return strlen($b) - strlen($a);
        });

        $hook_type = $is_action_not_filter ? 'action' : 'filter';

        // the hook name has a variable, so we first check it against hooks that use a variable too only, to see if we get a match here already.
        $dynamic_hook_name_key = array_search($normalized_hook_name, $dynamic_hook_names, true);
        if ($dynamic_hook_name_key !== false) {
            $hook = static::$hooks[ $dynamic_hook_name_key ];

            // null: action used as filter, or the other way around.
            return $hook['hook_type'] === $hook_type ? $hook : null;
        }

        $unsure_match = null;
        foreach ($dynamic_hook_names as $dynamic_hook_name => $normalized_dynamic_hook_name) {
            if (static::$hooks[ $dynamic_hook_name ]['hook_type'] !== $hook_type) {
                // don't match actions with filters here, so we will get an error later on.
                continue;
            }

            // fully dynamic hooks like {$tag} cannot be used here, as they would match all hooks
            // same for {$tag}_{$hello}.
            $dynamic_removed = ltrim(str_replace('{$abc}', '', $normalized_dynamic_hook_name), '_');
            if (empty($dynamic_removed)) {
                continue;
            }

            // need to escape it beforehand, since we insert regex into it.
            $preg_hook_name = preg_quote($normalized_dynamic_hook_name, '/');
            // dot for dynamic hook names, e.g. load-edit.php
            // may contain a variable if the hook name is dynamic too.
            if (preg_match('/^' . str_replace('\{\$abc\}', '({\$)?[\w:>.[\]\'$\/@-]+}?', $preg_hook_name) . '$/', $hook_name) === 1) {
                return static::$hooks[ $dynamic_hook_name ];
            }

            // e.g. a class name or an empty string: it can be this hook, or an unrelated one.
            if (preg_match('/^' . str_replace('\{\$abc\}', '.*', $preg_hook_name) . '$/s', $hook_name) === 1) {
                $unsure_match ??= [
                    'hook_type' => $hook_type,
                    'types' => [],
                    'deprecated' => false,
                    'minimum_invoke_args' => null,
                ];
            }
        }

        return $unsure_match;
    }

    /**
     * The name of the hook as Psalm knows it, or its pattern.
     *
     * @param ?Union $type the type of an analyzed name. The params and the return type provider must get the same name,
     *                     and there is no type yet for the first one.
     */
    private static function getHookName(Expr $name, ?Context $context, StatementsSource $statements_source, ?Union $type = null): ?string
    {
        $type ??= static::getTypeFromArg($name, $context, $statements_source);

        if ($type !== null && $type->isSingleStringLiteral()) {
            return $type->getSingleStringLiteral()->value;
        }

        $pattern = static::getDynamicHookName($name);

        // a name with __CLASS__ is a single one, which is unknown here.
        return $pattern === null || str_contains($pattern, '{$__') ? null : $pattern;
    }

    #[\Override]
    public static function afterEveryFunctionCallAnalysis(AfterEveryFunctionCallAnalysisEvent $event): void
    {
        $function_id = $event->getFunctionId();
        $hook_type = match ($function_id) {
            'apply_filters', 'apply_filters_ref_array', 'apply_filters_deprecated' => 'filter',
            'do_action', 'do_action_ref_array', 'do_action_deprecated' => 'action',
            // there are custom implementations of "deprecated_hook", e.g. for "wcs".
            default => str_ends_with($function_id, '_deprecated_hook') ? '' : null,
        };
        if ($hook_type === null) {
            return;
        }

        $statements_source = $event->getStatementsSource();
        $name = CallArgument::find($event->getExpr()->args, 0, $hook_type === '' ? 'hook' : 'hook_name');
        $hook_name = $name === null ? null : self::getHookName($name, $event->getContext(), $statements_source, $statements_source->getNodeTypeProvider()->getType($name));
        if ($hook_name === null) {
            return;
        }

        if ($hook_type === '') {
            // hook type is irrelevant and won't be used when overriding
            // in case the hook is not registered yet, it will eventually be registered and the hook type and types will be set.
            static::registerHook($hook_name, [], '', true);
            return;
        }

        $is_deprecated = str_ends_with($function_id, '_deprecated');
        $hook = static::$hooks[ $hook_name ] ?? static::getDynamicHookData($hook_name, $hook_type === 'action');
        if ($hook !== null) {
            if (! $is_deprecated && $hook['deprecated']) {
                $code_location = new CodeLocation($statements_source, $event->getExpr());
                $suggestion = $hook_type === 'filter' ? 'apply_filters_deprecated' : 'do_action_deprecated';
                IssueBuffer::accepts(
                    new DeprecatedHook(
                        'Hook "' . $hook_name . '" is deprecated. If you still need this, check if there is a replacement for it. Otherwise, if this is a 3rd party ' . $hook_type . ', you can remove it. If it is your own/custom, please use "' . $suggestion . '" here instead and add an "@deprecated new" comment in the phpdoc',
                        $code_location,
                    ),
                    $statements_source->getSuppressedIssues(),
                );
            }
            return;
        }

        // the arguments of one invocation say nothing about the ones of the others.
        static::registerHook($hook_name, [], $hook_type, $is_deprecated, true);
    }

    /**
     * @return non-empty-list<lowercase-string>
     *
     * @psalm-pure
     */
    #[\Override]
    public static function getFunctionIds(): array
    {
        return [
            'add_action',
            'add_filter',
            'do_action',
            'do_action_ref_array',
            'do_action_deprecated',
            'apply_filters',
            'apply_filters_ref_array',
            'apply_filters_deprecated',
            'did_action',
            'did_filter',
            'doing_action',
            'doing_filter',
            'has_action',
            'has_filter',
            'remove_action',
            'remove_filter',
            'remove_all_actions',
            'remove_all_filters',
            'wp_parse_url',
        ];
    }

    /**
     * @return ?array<int, Psalm\Storage\FunctionLikeParameter>
     */
    #[\Override]
    public static function getFunctionParams(FunctionParamsProviderEvent $event): ?array
    {
        $function_id = $event->getFunctionId();
        if (! in_array($function_id, static::getFunctionIds(), true)) {
            return null;
        }

        if ($function_id === 'wp_parse_url') {
            return null;
        }

        // @todo not supported yet below
        if (in_array($function_id, [ 'do_action_ref_array', 'do_action_deprecated', 'apply_filters_ref_array', 'apply_filters_deprecated' ], true)) {
            return null;
        }

        $statements_source = $event->getStatementsSource();
        $code_location = $event->getCodeLocation();

        $is_action = $function_id === 'add_action';
        $is_action_not_filter = str_contains($function_id, 'action');
        $is_invoke = in_array($function_id, [ 'do_action', 'apply_filters' ], true);

        $context = $event->getContext();
        $call_args = $event->getCallArgs();
        $name = CallArgument::find($call_args, 0, 'hook_name');
        $hook_name = $name === null ? null : self::getHookName($name, $context, $statements_source);
        if ($name === null || $hook_name === null) {
            return null;
        }

        $hook = static::$hooks[ $hook_name ] ?? static::getDynamicHookData($hook_name, $is_action_not_filter);
        if ($hook === null && isset(static::$guesses[ $hook_name ])) {
            $hook = [
                'hook_type' => $is_action_not_filter ? 'action' : 'filter',
                'types' => [],
                'deprecated' => false,
                'minimum_invoke_args' => null,
            ];
        }

        if (! $hook) {
            // if we declare/invoke the hook, the hook obviously exists: the stubbed params are used.
            // the collector may not have read a name only the analysis resolves, so "not found" proves nothing for it.
            $is_read_name = static::getDynamicHookName($name) !== null || Handler\HookCollector::getLiteralHookName(
                $statements_source->getCodebase(),
                $name,
                $statements_source->getNamespace(),
                $statements_source->getFQCLN(),
            ) !== null;
            if (! $is_invoke && $code_location && $is_read_name) {
                IssueBuffer::accepts(
                    new HookNotFound(
                        'Hook "' . $hook_name . '" not found',
                        $code_location,
                    ),
                    $statements_source->getSuppressedIssues(),
                );
            }
            return null;
        }

        $hook_type = $hook['hook_type'];

        if ($is_action_not_filter && $hook_type !== 'action') {
            if ($code_location) {
                IssueBuffer::accepts(
                    new HookNotFound(
                        'Hook "' . $hook_name . '" is a filter not an action',
                        $code_location,
                    ),
                    $statements_source->getSuppressedIssues(),
                );
            }

            return null;
        }

        if (! $is_action_not_filter && $hook_type !== 'filter') {
            if ($code_location) {
                IssueBuffer::accepts(
                    new HookNotFound(
                        'Hook "' . $hook_name . '" is an action not a filter',
                        $code_location,
                    ),
                    $statements_source->getSuppressedIssues(),
                );
            }

            return null;
        }

        if (! $is_invoke && $hook['deprecated'] === true && $code_location) {
            IssueBuffer::accepts(
                new DeprecatedHook(
                    'Hook "' . $hook_name . '" is deprecated',
                    $code_location,
                ),
                $statements_source->getSuppressedIssues(),
            );
        }

        $hook_types = $hook['types'];
        $minimum_invoke_args = $hook['minimum_invoke_args'];
        // don't modify the param types for utility types, since the stubbed ones are fine.
        if ($is_invoke ? $minimum_invoke_args === null : ! in_array($function_id, [ 'add_action', 'add_filter' ], true)) {
            return null;
        }

        foreach ($call_args as $call_arg) {
            // the params of an invocation have no names, and an unpacked array can be any of the arguments.
            if ($call_arg->unpack || ($is_invoke && $call_arg->name !== null)) {
                return null;
            }
        }

        $max_params = count($hook_types);
        if ($is_invoke) {
            // the first argument is the hook name.
            $num_args = count($call_args) - 1;
            // more arguments than known: the collector could not read the name of this call.
            if ($num_args > $max_params || ($num_args === 0 && ! $is_action_not_filter)) {
                return null;
            }

            return [
                // generic non-empty string (don't use $hook_name, as it will report false positives for dynamic hook names that contain a variable).
                new FunctionLikeParameter('hook_name', false, Type::getNonEmptyString(), null, null, null, false),
                // when not all params should be required, we set all others to optional.
                ...self::getHookParams($hook_types, static::$requireAllParams === true ? $max_params : $num_args),
            ];
        }

        $callback = CallArgument::find($call_args, 1, 'callback');
        $accepted_args = CallArgument::find($call_args, 3, 'accepted_args');
        // null: unknown, all params are optional then.
        $num_args = match (true) {
            $accepted_args === null => 1,
            $accepted_args instanceof PhpParser\Node\Scalar\Int_ => $accepted_args->value,
            default => null,
        };

        // we must slice, to get the number of params matching the number of args, so it will report an error if the number is wrong.
        $hook_types = array_slice($hook_types, 0, $num_args);
        $has_all_params = count($hook_types) === $num_args;
        if ($minimum_invoke_args === null) {
            $num_args = null;
        }

        // all args that go above the minimum invoke args must be optional.
        $hook_params = self::getHookParams($hook_types, min($num_args ?? 0, $minimum_invoke_args ?? 0));

        $get_type = static fn(Expr $expr): ?Union => static::getTypeFromArg($expr, $context, $statements_source);

        // the default is 1 accepted arg, but this hook does not have any: WordPress passes an empty string to the callback,
        // which user functions ignore, but built-in ones don't.
        // if accepted args are provided psalm will report an InvalidArgument error by default already.
        if ($is_action && $max_params === 0 && $num_args !== null && $accepted_args === null && $callback !== null && $code_location) {
            $built_in = HookCallback::getBuiltInWithoutParams($callback, $get_type);
            if ($built_in !== null) {
                IssueBuffer::accepts(
                    new HookInvalidArgs(
                        'Hook "' . $hook_name . '" does not accept any args, but WordPress passes an empty string to the callback and the built-in function "' . $built_in . '" throws on it. Please pass 0 as 4th argument',
                        $code_location,
                    ),
                    $statements_source->getSuppressedIssues(),
                );
            }
        }

        $min_args = 0;
        if ($is_action) {
            // WordPress discards the value. Even void is too strict: a callback without a declared return type is reported.
            $return_type = null;
        } else {
            // technically 0 is allowed for add_filter, however it doesn't make sense since any previously filtered values would not be used and this is the wrong way to use a filter.
            $min_args = 1;
            // add_filter callback must return the same type as the first documented parameter (2nd arg).
            $return_type = $hook['types'][0] ?? Type::getMixed();

            // for bool we can use 0, so "__return_true" and "__return_false" can be used without error, as for bool only (!) filters the previous value doesn't matter
            // allow this for "mixed" too, since it could be bool and we don't want to force types on badly/non-documented filters
            // same for single int type, where any previously filtered in values are often irrelevant.
            if ($return_type->isBool() || $return_type->isMixed() || $return_type->isInt()) {
                $min_args = 0;
            }
        }

        if ($num_args === null) {
            $args_type = Type::getInt();
            // null params: the number of params can't be checked, the return type of a filter still can.
            $callable_types = [ new TCallable(null, $return_type) ];
            // the params of a closure take their types from the hook. Psalm does not check the return type of a string against a union.
            if ($callback instanceof Expr\Closure || $callback instanceof Expr\ArrowFunction) {
                $other_params = $has_all_params ? [] : [ new FunctionLikeParameter('params', false, Type::getMixed(), is_variadic: true) ];
                $callable_types[] = new TCallable([ ...$hook_params, ...$other_params ], $return_type);
            }
        } else {
            $args_type = $max_params === 0 || $min_args >= $max_params ? Type::getInt(false, $max_params) : new Union([ new TIntRange($min_args, $max_params) ]);
            $callable_types = [ new TCallable($hook_params, $return_type) ];
        }

        if ($num_args !== null && $accepted_args === null) {
            // WordPress passes 1 arg by default, which a callback without params ignores.
            $takes_no_params = match (true) {
                $hook_params === [] => true,
                $callback === null => null,
                default => HookCallback::takesNoParams($callback, $get_type, $statements_source),
            };

            if ($takes_no_params !== false) {
                $no_params_type = new TCallable([], $return_type);
                // a union loses the signature in the messages, so only use it if the callback is unknown.
                $callable_types = $takes_no_params ? [ $no_params_type ] : [ $no_params_type, ...$callable_types ];
            }
        }

        $return = [
            // the first argument of each FunctionLikeParameter must match the param name of the function to allow the use of named arguments.
            new FunctionLikeParameter('hook_name', false, Type::getNonEmptyString(), null, null, null, false),
            new FunctionLikeParameter('callback', false, new Union($callable_types), null, null, null, false),
            // $is_optional arg in FunctionLikeParameter is true by default, so we can just set type of int directly without null (since it's not nullable anyway)
            new FunctionLikeParameter('priority', false, Type::getInt()),
            new FunctionLikeParameter('accepted_args', false, $args_type),
        ];

        return $return;
    }

    /**
     * @param list<Union> $types
     * @return list<FunctionLikeParameter>
     */
    private static function getHookParams(array $types, int $required_count): array
    {
        $params = [];
        foreach ($types as $i => $type) {
            $params[] = new FunctionLikeParameter('param', false, $type, null, null, null, $i >= $required_count);
        }

        return $params;
    }

    #[\Override]
    public static function getFunctionReturnType(FunctionReturnTypeProviderEvent $event): ?Union
    {
        // unlike the stub, it follows ignoreInternalFunctionFalseReturn and ignoreInternalFunctionNullReturn.
        if ($event->getFunctionId() === 'wp_parse_url') {
            return ParseUrlReturnTypeProvider::getFunctionReturnType($event);
        }

        // use the stubbed type for the others.
        if ($event->getFunctionId() !== 'apply_filters') {
            return null;
        }

        $name = CallArgument::find($event->getCallArgs(), 0, 'hook_name');
        $hook_name = $name === null ? null : self::getHookName($name, $event->getContext(), $event->getStatementsSource());
        if ($hook_name === null) {
            return null;
        }

        $hook = static::$hooks[ $hook_name ] ?? static::getDynamicHookData($hook_name, false);

        // if it's not a filter.
        if (isset($hook['hook_type']) && $hook['hook_type'] !== 'filter') {
            // can't happen unless there is a filter and an action with the same name
            // or a dynamic filter name matches an action name.
            return Type::getNull();
        }

        // add_filter callback must return the same type as the first documented parameter (2nd arg).
        return $hook['types'][0] ?? null;
    }

    protected static function getTypeFromArg(Expr $parser_param, ?Context $context, StatementsSource $statements_source): ?Union
    {
        // the context has the value before the assignment.
        if ($parser_param instanceof Assign || $parser_param instanceof AssignRef || $parser_param instanceof AssignOp || $parser_param instanceof PreInc || $parser_param instanceof PreDec) {
            return null;
        }

        if (isset($statements_source->node_data)) {
            $mode_type = SimpleTypeInferer::infer(
                $statements_source->getCodebase(),
                $statements_source->node_data,
                $parser_param,
                $statements_source->getAliases(),
                $statements_source,
                null,
                $statements_source->getFQCLN(),
            );

            if (! $mode_type && $parser_param instanceof PhpParser\Node\Expr\ConstFetch) {
                $mode_type = ConstFetchAnalyzer::getFetchedConstType($statements_source, $parser_param, $context);
            }

            if ($mode_type) {
                return $mode_type;
            }
        }

        $extended_var_id = ExpressionIdentifier::getExtendedVarId(
            $parser_param,
            null,
            $statements_source,
        );

        if (! $extended_var_id) {
            return null;
        }

        // if it's set return the type of the variable, otherwise set it to null (mixed via fallback).
        return $context?->vars_in_scope[ $extended_var_id ] ?? null;
    }

    /**
     * @param string $hook_name
     * @param array<int<0, max>, Union> $types
     * @param ''|'action'|'filter' $hook_type
     * @param bool $has_unknown_args whether there may be other arguments than $types
     * @return void
     */
    public static function registerHook(string $hook_name, array $types, string $hook_type, bool $is_deprecated, bool $has_unknown_args = false)
    {
        // patterns like "{$group}/{$event}" or "{$__CLASS__}_init" match unrelated hooks.
        if (str_contains($hook_name, '{$__') || preg_match('/\w/', (string) preg_replace('/{(?:[^{}]+|(?R))*+}/', '', $hook_name)) !== 1) {
            $types = [];
            $is_deprecated = false;
            $has_unknown_args = true;
        }

        // calls to "_deprecated_hook" say nothing else about the hook.
        if (isset(static::$hooks[ $hook_name ]) && $hook_type === '') {
            static::$hooks[ $hook_name ]['deprecated'] = static::$hooks[ $hook_name ]['deprecated'] || $is_deprecated;

            return;
        }

        // a filter needs a value.
        $minimum_invoke_args = $has_unknown_args || ($types === [] && $hook_type === 'filter') ? null : count($types);

        // if this hook is registered already.
        if (isset(static::$hooks[ $hook_name ])) {
            $known_invoke_args = static::$hooks[ $hook_name ]['minimum_invoke_args'];
            if ($known_invoke_args === null || $minimum_invoke_args === null) {
                $minimum_invoke_args = null;
            } elseif (static::$hooks[ $hook_name ]['hook_type'] !== '') {
                $minimum_invoke_args = min($known_invoke_args, $minimum_invoke_args);
            }

            // the name can be the one of an action and of a filter: the kind belongs to the types.
            if ($types === [] && static::$hooks[ $hook_name ]['hook_type'] !== '') {
                $hook_type = static::$hooks[ $hook_name ]['hook_type'];
            }
            // if we have more types than already registered, we overwrite existing ones, but keep additional ones (array_merge would combine them which is wrong)
            // except where type is "mixed" and we have a more specific type, we keep the more specific type
            // we do not merge types together, as this would lead to a complete chaos and no PHPDocs matching up whatsoever.
            foreach ($types as $key => $param_type) {
                if (! isset(static::$hooks[ $hook_name ]['types'][ $key ])) {
                    // new type has more types than existing.
                    break;
                }

                if ($param_type->isMixed()) {
                    $types[ $key ] = static::$hooks[ $hook_name ]['types'][ $key ];
                }
            }
            $types += static::$hooks[ $hook_name ]['types'];

            // if it's deprecated anywhere, keep it deprecated.
            $is_deprecated = static::$hooks[ $hook_name ]['deprecated'] === true ? true : $is_deprecated;
        }

        // if there are keys missing, e.g. due to an invalid docblock, we need to set them to mixed.
        if ($types !== []) {
            $types += array_fill(0, max(array_keys($types)) + 1, Type::getMixed());
            ksort($types);
        }

        static::$hooks[ $hook_name ] = [
            'hook_type' => $hook_type,
            'types' => array_values($types),
            'deprecated' => $is_deprecated,
            'minimum_invoke_args' => $minimum_invoke_args,
        ];
    }
}

final class HookNodeVisitor extends PhpParser\NodeVisitorAbstract
{
    /**
     * The hook type, the position and the name of the param with the hook name, and the position of the param "args" with
     * the arguments of the hook.
     */
    private const DECLARATIONS = [
        'apply_filters' => [ 'filter', 0, 'hook_name', null ],
        'apply_filters_ref_array' => [ 'filter', 0, 'hook_name', 1 ],
        'apply_filters_deprecated' => [ 'filter', 0, 'hook_name', 1 ],
        'do_action' => [ 'action', 0, 'hook_name', null ],
        'do_action_ref_array' => [ 'action', 0, 'hook_name', 1 ],
        'do_action_deprecated' => [ 'action', 0, 'hook_name', 1 ],
        'wp_schedule_event' => [ 'action', 2, 'hook', 3 ],
        'wp_schedule_single_event' => [ 'action', 1, 'hook', 2 ],
        // WooCommerce action scheduler.
        'as_schedule_recurring_action' => [ 'action', 2, 'hook', 3 ],
        'as_schedule_cron_action' => [ 'action', 2, 'hook', 3 ],
        'as_schedule_single_action' => [ 'action', 1, 'hook', 2 ],
        'as_enqueue_async_action' => [ 'action', 0, 'hook', 1 ],
    ];

    /** @var ?PhpParser\Comment\Doc */
    protected $last_doc = null;

    /** @var list<array{name: string, hook_type: ''|'action'|'filter', types: list<Union>, deprecated: bool, has_unknown_args: bool}> */
    public $hooks = [];

    /** @var array<string, true> */
    public array $guesses = [];

    /** @var array<string, string> the last literal assigned to a variable, in any scope */
    private array $literals = [];

    /**
     * @var string
     */
    protected $useNamespace = '';

    /**
     * @var array<string, string>
     */
    protected $useStatements = [];

    /** @var list<?string> */
    private array $class_names = [];

    public function __construct(private readonly Codebase $codebase) {}

    private function getHookName(PhpParser\Node\Expr $name): ?string
    {
        // hooks of other files are matched by value, so a constant has to be resolved to its value
        return Handler\HookCollector::getLiteralHookName(
            $this->codebase,
            $name,
            $this->useNamespace === '' ? null : $this->useNamespace,
            $this->class_names === [] ? null : end($this->class_names),
        ) ?? Plugin::getDynamicHookName($name);
    }

    #[\Override]
    public function leaveNode(PhpParser\Node $node)
    {
        if ($node instanceof PhpParser\Node\Stmt\ClassLike) {
            array_pop($this->class_names);
        }

        return null;
    }

    #[\Override]
    public function enterNode(PhpParser\Node $node)
    {
        if ($node instanceof PhpParser\Node\Stmt\ClassLike) {
            $this->class_names[] = $node->name === null ? null : ltrim($this->useNamespace . '\\' . $node->name->toString(), '\\');
        }

        // see visitor.php for original code.
        if ($node instanceof Namespace_) {
            // as soon as there is a new namespace, we need to empty the useStatements, as there will be new ones for the given namespace.
            // "namespace { ... }" has no name: it is the global namespace.
            $this->useNamespace = $node->name === null ? '' : $node->name->toString();
            $this->useStatements = [];
            return null;
        }

        // normal "use" statements.
        if ($node instanceof UseItem) {
            // must implode, before we remove the class name from the array.
            $fqcn = $node->name->toString();

            // sometimes happens as an artifact of GroupUse below and can be ignored.
            if (empty($fqcn)) {
                return null;
            }

            // some have unnecessary leading \ in "use", we need to remove.
            $fqcn = ltrim($fqcn, '\\');

            // technically not needed, since the namespace is included in the stubs
            // changing it anyway, to make things easier to follow/read, as the stubs are a massive file usually.
            $fqcn = preg_replace('/^namespace\\\\/', $this->useNamespace . '\\', $fqcn, 1);

            // if "as" is used, it's set as alias.
            if (! empty($node->alias->name)) {
                // class names are unique, so we use them as keys of the array
                // however it might already be set by a GroupUse, in which case we don't want to override it, as we would set a wrong value here.
                if (empty($this->useStatements[ $node->alias->name ])) {
                    $this->useStatements[ $node->alias->name ] = $fqcn;
                }
            } else {
                $class_name = $node->name->getLast();

                // might already be set by a GroupUse.
                if (empty($this->useStatements[ $class_name ])) {
                    $this->useStatements[ $class_name ] = $fqcn;
                }
            }

            return null;
        }

        // like "use superWC\special\{Order, Extra\Refund, User};".
        if ($node instanceof GroupUse) {
            // some have unnecessary leading \ in them, we need to remove first.
            $fqcn_prefix = ltrim($node->prefix->toString(), '\\');

            foreach ($node->uses as $use_object) {
                $fqcn = $use_object->name->toString();
                if (empty($fqcn)) {
                    continue;
                }

                // some have invalid leading \ in them, we need to remove first.
                $fqcn = $fqcn_prefix . '\\' . ltrim($fqcn, '\\');
                $fqcn = preg_replace('/^namespace\\\\/', $this->useNamespace . '\\', $fqcn, 1);

                if (! empty($use_object->alias->name)) {
                    $this->useStatements[ $use_object->alias->name ] = $fqcn;
                } else {
                    $this->useStatements[ $use_object->name->getLast() ] = $fqcn;
                }
            }

            return null;
        }
        // end of visitor.php duplicate code.

        // "return apply_filters" will assign the phpdoc to the return instead of the apply_filters, so we need to store it
        // "$var = apply_filters" directly after a function declaration
        // "echo apply_filters"
        // cannot do this for all cases, as often it will assign completely wrong stuff otherwise
        // PHP-Parser 5 attaches the phpdoc of "$var = apply_filters" to the expression statement only
        if ($node->getDocComment() && ($node instanceof FuncCall || $node instanceof Return_ || $node instanceof Variable || $node instanceof Echo_ || $node instanceof Expression)) {
            $this->last_doc = $node->getDocComment();
        } elseif (isset($this->last_doc) && ! $node instanceof FuncCall && ! $node instanceof Assign && ! $node instanceof Variable) {
            // if it's set already and this is not a FuncCall, reset it to null, since there's something else and it would be used incorrectly.
            $this->last_doc = null;
        }

        if ($node instanceof Assign && $node->var instanceof Variable && is_string($node->var->name) && $node->expr instanceof String_) {
            $this->literals[ $node->var->name ] = $node->expr->value;
        }

        if (! $node instanceof FuncCall || ! $node->name instanceof Name) {
            return null;
        }

        $function = (string) $node->name;
        // there are custom implementations of "deprecated_hook", e.g. for "wcs". They say nothing about the hook type.
        $declaration = self::DECLARATIONS[ $function ] ?? (str_ends_with($function, '_deprecated_hook') ? [ '', 0, 'hook', null ] : null);
        if ($declaration === null) {
            return null;
        }

        [ $hook_type, $name_position, $name_param, $args_position ] = $declaration;
        $doc = $this->last_doc;
        $this->last_doc = null;

        // the call may lack the hook name, or be a first-class callable.
        $name = CallArgument::find($node->args, $name_position, $name_param);
        $hook_name = $name === null ? null : $this->getHookName($name);
        if (! $hook_name) {
            if ($hook_type !== '' && $name instanceof Variable && is_string($name->name) && isset($this->literals[ $name->name ])) {
                $this->guesses[ $this->literals[ $name->name ] ] = true;
            }

            return null;
        }

        $is_deprecated = str_contains($function, '_deprecated');
        $types = $hook_type === '' ? [] : $this->getArgumentTypes($node, $args_position, $name_param === 'hook');
        $has_unknown_args = $types === null;
        if ($hook_type !== '' && $doc !== null) {
            // quick and dirty.
            $is_deprecated = $is_deprecated || preg_match('/\* *@deprecated/', $doc->getText()) === 1;

            $doc_types = $this->getDocblockTypes($doc, $types === null ? null : count($types));
            if ($doc_types !== null) {
                $types = array_pad($doc_types, count($types ?? []), Type::getMixed());
            }
        }

        // cannot assign to hooks directly, as this would mean we overwrite if this hook exists multiple times in this file
        // all type handling logic is better handled in a single place later where hooks get registered.
        $this->hooks[] = [
            'name' => $hook_name,
            'hook_type' => $hook_type,
            'types' => $types ?? [],
            'deprecated' => $is_deprecated,
            'has_unknown_args' => $has_unknown_args,
        ];

        return null;
    }

    /**
     * @return ?list<Union> null if the number of arguments is unknown
     */
    private function getArgumentTypes(FuncCall $call, ?int $args_position, bool $is_cron): ?array
    {
        foreach ($call->args as $arg) {
            if (! $arg instanceof Arg || $arg->unpack) {
                return null;
            }
        }

        if ($args_position === null) {
            return array_fill(0, count($call->args) - 1, Type::getMixed());
        }

        $args = CallArgument::find($call->args, $args_position, 'args');
        if ($args === null && $is_cron) {
            return [];
        }

        // an action without arguments passes an empty string, but not an empty array of them.
        if (! $args instanceof Array_ || (! $is_cron && $args->items === [])) {
            return null;
        }

        $types = [];
        foreach ($args->items as $item) {
            if ($item->unpack) {
                return null;
            }

            $value = $item->value;
            $types[] = match (true) {
                ! $is_cron => Type::getMixed(),
                $value instanceof String_, $value instanceof Cast\String_ => Type::getString(),
                $value instanceof Array_, $value instanceof Cast\Array_ => Type::getArray(),
                $value instanceof PhpParser\Node\Scalar\Int_, $value instanceof Cast\Int_ => Type::getInt(),
                $value instanceof PhpParser\Node\Scalar\Float_, $value instanceof Cast\Double => Type::getFloat(),
                $value instanceof PhpParser\Node\Expr\ConstFetch && in_array($value->name->toLowerString(), [ 'false', 'true' ], true), $value instanceof Cast\Bool_ => Type::getBool(),
                $value instanceof Cast\Object_ => Type::getObject(),
                default => Type::getMixed(),
            };
        }

        return $types;
    }

    /**
     * @return ?list<Union> the types of the first $count params, null if the docblock is invalid
     */
    private function getDocblockTypes(PhpParser\Comment\Doc $doc, ?int $count): ?array
    {
        try {
            $doc_block = phpDocumentor\Reflection\DocBlockFactory::createInstance()->create(
                $doc->getText(),
                new phpDocumentor\Reflection\Types\Context($this->useNamespace, $this->useStatements),
            );
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            return null;
        }

        $types = [];
        foreach (array_slice($doc_block->getTagsByName('param'), 0, $count) as $param) {
            $type = $param instanceof phpDocumentor\Reflection\DocBlock\Tags\Param ? $param->getType() : null;
            // set to mixed - if we skip it, it will mess up all subsequent args.
            try {
                $types[] = $type === null ? Type::getMixed() : Type::parseString($type->__toString());
            } catch (TypeParseTreeException $e) {
                $types[] = Type::getMixed();
            }
        }

        return $types;
    }
}

final class HookNotFound extends PluginIssue {}

final class HookInvalidArgs extends PluginIssue {}

final class DeprecatedHook extends PluginIssue {}
