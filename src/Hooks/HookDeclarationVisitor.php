<?php

namespace PsalmWordPress\Hooks;

use phpDocumentor;
use PhpParser;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\Cast;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Echo_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\UseItem;
use Psalm\Codebase;
use Psalm\Exception\TypeParseTreeException;
use Psalm\Type;
use Psalm\Type\Union;
use PsalmWordPress\Handler\HookCollector;
use PsalmWordPress\Plugin;

final class HookDeclarationVisitor extends PhpParser\NodeVisitorAbstract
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
        return HookCollector::getLiteralHookName(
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
