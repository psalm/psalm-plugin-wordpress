<?php

namespace Psalm\WordPressPlugin\Hooks;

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

/**
 * Registers the hooks that the calls in a file declare.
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

    private ?PhpParser\Comment\Doc $last_doc = null;

    /** @var array<string, string> the last literal assigned to a variable, in any scope */
    private array $literals = [];

    private string $namespace = '';

    /** @var array<string, string> the imported names by alias */
    private array $imports = [];

    /** @var list<?string> */
    private array $class_names = [];

    public function __construct(private readonly Codebase $codebase) {}

    private function getHookName(PhpParser\Node\Expr $name): ?string
    {
        return HookName::readBeforeAnalysis(
            $this->codebase,
            $name,
            $this->namespace === '' ? null : $this->namespace,
            $this->class_names === [] ? null : end($this->class_names),
        );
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
            $this->class_names[] = $node->name === null ? null : ltrim($this->namespace . '\\' . $node->name->toString(), '\\');
        }

        if ($node instanceof Namespace_) {
            // "namespace { ... }" has no name: it is the global namespace. The imports are the ones of the namespace.
            $this->namespace = $node->name === null ? '' : $node->name->toString();
            $this->imports = [];

            return null;
        }

        // like "use superWC\special\{Order, Extra\Refund, User};".
        if ($node instanceof GroupUse) {
            foreach ($node->uses as $use) {
                $this->imports[$use->getAlias()->toString()] = $node->prefix->toString() . '\\' . $use->name->toString();
            }

            return null;
        }

        if ($node instanceof UseItem) {
            // the items of a group are visited after it, without the prefix.
            $this->imports[$node->getAlias()->toString()] ??= $node->name->toString();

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
            if ($doc_types !== null) {
                $types = array_pad($doc_types, count($types ?? []), Type::getMixed());
            }
        }

        HookRegistry::register($hook_name, $kind, $types ?? [], $is_deprecated, $has_unknown_args, self::passesReferences($node, $args_position, $kind));

        return null;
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
     * @return ?list<Union> the types of the first $count params, null if the docblock is invalid
     */
    private function getDocblockTypes(PhpParser\Comment\Doc $doc, ?int $count): ?array
    {
        try {
            $doc_block = phpDocumentor\Reflection\DocBlockFactory::createInstance()->create(
                $doc->getText(),
                new phpDocumentor\Reflection\Types\Context($this->namespace, $this->imports),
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
