<?php

namespace Psalm\WordPressPlugin\Hooks;

use PhpParser;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\MagicConst;
use PhpParser\Node\Scalar\String_;
use Psalm\Aliases;
use Psalm\Codebase;
use Psalm\Context;
use Psalm\Internal\Analyzer\Statements\Expression\Fetch\ConstFetchAnalyzer;
use Psalm\Internal\Analyzer\Statements\Expression\SimpleTypeInferer;
use Psalm\Internal\Provider\NodeDataProvider;
use Psalm\StatementsSource;
use Psalm\Type\Atomic\TGlobalConstant;
use Psalm\Type\Union;

/**
 * Reads the name of a hook from an expression: a literal like `save_post`, or a pattern like `save_post_{$post_type}`
 * if a part of it is variable. The patterns are written as wp-hooks/generator does.
 *
 * @internal
 */
final class HookName
{
    /**
     * The name of the hook as Psalm knows it, or its pattern.
     *
     * @param ?Union $type the type of an analyzed name. The params and the return type provider must get the same name,
     *                     and there is no type yet for the first one.
     */
    public static function read(Expr $name, ?Context $context, StatementsSource $statements_source, ?Union $type = null): ?string
    {
        $type ??= CallArgument::getType($name, $context, $statements_source);

        if ($type !== null && $type->isSingleStringLiteral()) {
            return $type->getSingleStringLiteral()->value;
        }

        $pattern = self::getPattern($name);

        // a name with __CLASS__ is a single one, which is unknown here.
        return $pattern === null || str_contains($pattern, '{$__') ? null : $pattern;
    }

    /**
     * The name as HookCollector knows it, without the types of variables.
     *
     * @param ?string $self_class the class with the call
     */
    public static function readBeforeAnalysis(Codebase $codebase, Expr $name, ?string $namespace, ?string $self_class): ?string
    {
        // hooks of other files are matched by value, so a constant has to be resolved to its value
        return self::getLiteral($codebase, $name, $namespace, $self_class) ?? self::getPattern($name);
    }

    /**
     * Replaces the variable parts of a pattern.
     */
    public static function replaceVariables(string $hook_name, string $replacement): string
    {
        return (string) preg_replace('/{(?:[^{}]+|(?R))*+}/', $replacement, $hook_name);
    }

    private static function getLiteral(Codebase $codebase, Expr $name, ?string $namespace, ?string $self_class): ?string
    {
        // Psalm doesn't know the constants of a namespace in 'shop_' . SAVED
        if ($name instanceof Expr\BinaryOp\Concat) {
            $parts = [ self::getLiteral($codebase, $name->left, $namespace, $self_class), self::getLiteral($codebase, $name->right, $namespace, $self_class) ];

            return in_array(null, $parts, true) ? null : implode('', $parts);
        }

        // names are resolved by the parser already, the imports are not needed
        if ($name instanceof Expr\ConstFetch) {
            /** @var ?string $resolved null if it can be a constant of the namespace or a global one */
            $resolved = $name->name->getAttribute('resolvedName');
            /** @var string $const_name */
            $const_name = $resolved ?? $name->name->getAttribute('namespacedName');
            $types = ConstFetchAnalyzer::getTypesOfGlobalConstant($codebase, new TGlobalConstant($const_name, $resolved === null ? $name->name->toString() : null));
            $type = count($types) === 1 ? reset($types) : null;
        } else {
            $type = SimpleTypeInferer::infer($codebase, new NodeDataProvider(), $name, new Aliases($namespace), null, null, $self_class);
        }

        return $type !== null && $type->isSingleStringLiteral() ? $type->getSingleStringLiteral()->value : null;
    }

    private static function getPattern(Expr $name): ?string
    {
        $hook_name = self::getPart($name);

        // "{$hook}" of one file says nothing about "{$hook}" of another one: without a literal part the name is unknown.
        return $hook_name !== null && trim(self::replaceVariables($hook_name, ''), '_') !== ''
            ? $hook_name
            : null;
    }

    private static function getPart(object $arg): ?string
    {
        // variable or 'foo' . $bar variable hook name
        // "foo_{$my_var}_bar" is the wp-hooks-generator style, we need to mimic.
        if ($arg instanceof Variable) {
            return is_string($arg->name) ? '{$' . $arg->name . '}' : null;
        }

        if ($arg instanceof PhpParser\Node\Scalar\InterpolatedString) {
            $hook_name = '';
            foreach ($arg->parts as $part) {
                $resolved_part = self::getPart($part);
                if ($resolved_part === null) {
                    return null;
                }

                $hook_name .= $resolved_part;
            }

            return $hook_name;
        }

        if ($arg instanceof PhpParser\Node\Expr\BinaryOp\Concat) {
            $hook_name = self::getPart($arg->left);
            if (is_null($hook_name)) {
                return null;
            }

            $temp = self::getPart($arg->right);
            if (is_null($temp)) {
                return null;
            }

            $hook_name .= $temp;

            return $hook_name;
        }

        if ($arg instanceof String_ || $arg instanceof PhpParser\Node\InterpolatedStringPart || $arg instanceof PhpParser\Node\Scalar\Int_) {
            return (string) $arg->value;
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
            $temp = self::getPart($arg->class);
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
            $temp = self::getPart($arg->var);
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
            $key_hook_name = $arg->dim === null ? null : self::getPart($arg->dim);
            if (is_null($key_hook_name)) {
                return null;
            }

            // need to check recursively.
            $temp = self::getPart($arg->var);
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
}
