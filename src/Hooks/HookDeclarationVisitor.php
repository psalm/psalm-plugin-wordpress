<?php

namespace Psalm\WordPressPlugin\Hooks;

use PhpParser;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\Cast;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Echo_;
use PhpParser\Node\Stmt\ElseIf_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\Stmt\Use_;
use Psalm\Aliases;
use Psalm\Codebase;
use Psalm\DocComment;
use Psalm\Exception\DocblockParseException;
use Psalm\Exception\TypeParseTreeException;
use Psalm\Internal\Analyzer\CommentAnalyzer;
use Psalm\Internal\Type\TypeParser;
use Psalm\Internal\Type\TypeTokenizer;
use Psalm\Type;
use Psalm\Type\Union;

/**
 * Registers the hooks that the calls in a file declare, and the callbacks of `wp_ajax_*` and `admin_post_*`.
 *
 * @internal
 */
final class HookDeclarationVisitor extends PhpParser\NodeVisitorAbstract
{
    /**
     * The kind of the hook, the position and the name of the param with the hook name, and the position of the param "args" with
     * the arguments of the hook.
     */
    private const DECLARATIONS = [
        'apply_filters' => [ HookKind::Filter, 0, 'hook_name', null ],
        'apply_filters_ref_array' => [ HookKind::Filter, 0, 'hook_name', 1 ],
        'apply_filters_deprecated' => [ HookKind::Filter, 0, 'hook_name', 1 ],
        'do_action' => [ HookKind::Action, 0, 'hook_name', null ],
        'do_action_ref_array' => [ HookKind::Action, 0, 'hook_name', 1 ],
        'do_action_deprecated' => [ HookKind::Action, 0, 'hook_name', 1 ],
        'wp_schedule_event' => [ HookKind::Action, 2, 'hook', 3 ],
        'wp_schedule_single_event' => [ HookKind::Action, 1, 'hook', 2 ],
        // WooCommerce action scheduler.
        'as_schedule_recurring_action' => [ HookKind::Action, 2, 'hook', 3 ],
        'as_schedule_cron_action' => [ HookKind::Action, 2, 'hook', 3 ],
        'as_schedule_single_action' => [ HookKind::Action, 1, 'hook', 2 ],
        'as_enqueue_async_action' => [ HookKind::Action, 0, 'hook', 1 ],
    ];

    /** Type names of old docblocks. Psalm takes them for classes, at least with an upper case letter. */
    private const OLD_TYPES = [ 'boolean' => 'bool', 'callback' => 'callable', 'double' => 'float', 'integer' => 'int', 'list' => 'list', 'real' => 'float' ];

    private ?PhpParser\Comment\Doc $last_doc = null;

    /** @var array<string, string> the last literal assigned to a variable, in any scope */
    private array $literals = [];

    /** The namespace and the imported classes. */
    private Aliases $aliases;

    /** @var list<?string> */
    private array $class_names = [];

    /** @var non-empty-list<list<PhpParser\Node\Expr>> the conditions and looks at the user so far, for the file and each function around the node */
    private array $guards = [ [] ];

    public function __construct(
        private readonly Codebase $codebase,
        private readonly RequestHandlerReader $reader,
        private readonly string $file_path,
    ) {
        $this->aliases = new Aliases();
    }

    private function getHookName(PhpParser\Node\Expr $name): ?string
    {
        return HookName::readBeforeAnalysis(
            $this->codebase,
            $name,
            $this->aliases->namespace,
            $this->getClassName(),
        );
    }

    private function getClassName(): ?string
    {
        return $this->class_names === [] ? null : end($this->class_names);
    }

    #[\Override]
    public function leaveNode(PhpParser\Node $node)
    {
        if ($node instanceof PhpParser\Node\Stmt\ClassLike) {
            array_pop($this->class_names);
        } elseif ($node instanceof FunctionLike) {
            array_pop($this->guards);
        }

        return null;
    }

    #[\Override]
    public function enterNode(PhpParser\Node $node)
    {
        if ($node instanceof PhpParser\Node\Stmt\ClassLike) {
            $this->class_names[] = $node->name === null ? null : ltrim($this->aliases->namespace . '\\' . $node->name->toString(), '\\');
        }

        if ($node instanceof FunctionLike) {
            $this->guards[] = end($this->guards);
        } elseif ($node instanceof If_ || $node instanceof ElseIf_) {
            $this->guards[array_key_last($this->guards)][] = $node->cond;
        } elseif ($node instanceof CallLike && RequestHandlerReader::looksAtUser($node)) {
            $this->guards[array_key_last($this->guards)][] = $node;
        }

        if ($node instanceof Namespace_) {
            // "namespace { ... }" has no name: it is the global namespace. The imports are the ones of the namespace.
            $this->aliases = new Aliases($node->name?->toString());

            return null;
        }

        if ($node instanceof Use_ || $node instanceof GroupUse) {
            $prefix = $node instanceof GroupUse ? $node->prefix->toString() . '\\' : '';
            foreach ($node->uses as $use) {
                // a function or a constant can have the name of a class. Either the statement or the item has the type.
                if (($node->type | $use->type) === Use_::TYPE_NORMAL) {
                    $this->aliases->uses[$use->getAlias()->toLowerString()] = $prefix . $use->name->toString();
                }
            }

            return null;
        }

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
        if (in_array(RequestHandlerReader::getName($node), [ 'add_action', 'add_filter' ], true)) {
            $this->addRequestHandler($node);
        }

        // there are custom implementations of "deprecated_hook", e.g. for "wcs". They say nothing about the kind.
        $declaration = self::DECLARATIONS[ $function ] ?? (str_ends_with($function, '_deprecated_hook') ? [ null, 0, 'hook', null ] : null);
        if ($declaration === null) {
            return null;
        }

        [ $kind, $name_position, $name_param, $args_position ] = $declaration;
        $doc = $this->last_doc;
        $this->last_doc = null;

        // the call may lack the hook name, or be a first-class callable.
        $name = CallArgument::find($node->args, $name_position, $name_param);
        $hook_name = $name === null ? null : $this->getHookName($name);
        if ($hook_name === null || $hook_name === '') {
            if ($kind !== null && $name instanceof Variable && is_string($name->name) && isset($this->literals[ $name->name ])) {
                HookRegistry::addGuess($this->literals[ $name->name ]);
            }

            return null;
        }

        $is_deprecated = str_contains($function, '_deprecated');
        $types = $kind === null ? [] : $this->getArgumentTypes($node, $args_position, $name_param === 'hook');
        $has_unknown_args = $types === null;
        if ($kind !== null && $doc !== null) {
            // quick and dirty.
            $is_deprecated = $is_deprecated || preg_match('/\* *@deprecated/', $doc->getText()) === 1;

            $doc_types = $this->getDocblockTypes($doc, $types === null ? null : count($types));
            $types = array_pad($doc_types, count($types ?? []), Type::getMixed());
        }

        HookRegistry::register($hook_name, $kind, $types ?? [], $is_deprecated, $has_unknown_args, self::passesReferences($node, $args_position, $kind));

        return null;
    }

    private function addRequestHandler(FuncCall $call): void
    {
        $name = CallArgument::find($call->args, 0, 'hook_name');
        $callback = CallArgument::find($call->args, 1, 'callback');
        $hook_name = $name === null ? null : $this->getHookName($name);
        if ($hook_name === null || $callback === null || preg_match('/^(wp_ajax|admin_post)_/', $hook_name) !== 1) {
            return;
        }

        // WordPress checks the requests of its own hooks, such as wp_ajax_query-themes
        if ($this->reader->resolver->findFunction(strtr($hook_name, '-', '_'), $this->file_path) !== true) {
            RequestHandlers::add(
                $hook_name,
                $this->reader->resolver->findCallback($callback, $this->file_path, $this->aliases->namespace, $this->getClassName()),
                $this->reader->mayLookAtUser(end($this->guards), new ProjectFunction($this->file_path, 0, '', $this->getClassName(), $this->getClassName())),
            );
        }
    }

    /**
     * Whether `array( &$order )` is among the arguments.
     */
    private static function passesReferences(FuncCall $call, ?int $args_position, ?HookKind $kind): bool
    {
        $args = $args_position === null ? null : CallArgument::find($call->args, $args_position, 'args');
        foreach ($args instanceof Array_ ? $args->items : [] as $item) {
            // WP_Hook writes the value of a filter to the array. PHP copies the array then, and `&$this` becomes a value.
            $is_lost = $kind === HookKind::Filter && $item->value instanceof Variable && $item->value->name === 'this';
            if ($item->byRef && ! $is_lost) {
                return true;
            }
        }

        return false;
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
     * @return list<Union> the types of the first $count params, mixed for a missing or a broken type
     */
    private function getDocblockTypes(PhpParser\Comment\Doc $doc, ?int $count): array
    {
        $types = [];
        foreach (array_slice(DocComment::parsePreservingLength($doc, true)->tags['param'] ?? [], 0, $count) as $param) {
            try {
                $words = CommentAnalyzer::splitDocLine($param);
                // the type of $this is often a base class, but the callbacks expect the class that has the hook.
                $is_known = preg_match('/^[&.]*\$(?!this\b)/', $words[1] ?? '') === 1;
                $type = $is_known ? CommentAnalyzer::sanitizeDocblockType($words[0]) : 'mixed';

                $tokens = TypeTokenizer::getFullyQualifiedTokens($type, $this->aliases, self_fqcln: $this->getClassName());
                foreach ($tokens as $i => $token) {
                    // only a class name has the written name.
                    $name = strtolower($token[2] ?? '');
                    if (isset(self::OLD_TYPES[$name]) && ! isset($this->aliases->uses[$name])) {
                        $tokens[$i][0] = self::OLD_TYPES[$name];
                    }
                }

                $types[] = TypeParser::parseTokens($tokens);
            } catch (DocblockParseException|TypeParseTreeException|\InvalidArgumentException) {
                $types[] = Type::getMixed();
            }
        }

        return $types;
    }
}
