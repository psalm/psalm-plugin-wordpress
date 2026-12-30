<?php

namespace Psalm\WordPressPlugin\Hooks;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\MagicConst;
use Psalm\Codebase;
use Psalm\Internal\Analyzer\ClassLikeAnalyzer;
use Psalm\Internal\Codebase\InternalCallMapHandler;
use Psalm\Internal\MethodIdentifier;
use Psalm\Storage\ClassLikeStorage;
use Psalm\Storage\FunctionLikeStorage;
use Psalm\WordPressPlugin\Stubs;

/**
 * Finds the function that a call runs, before the analysis: only what the code names, without types of variables.
 *
 * The result is `true` for a function of WordPress or PHP, and null if it is not known which one runs or what it does.
 *
 * @internal
 */
final class FunctionResolver
{
    /** @var array<string, true> */
    private readonly array $wordpress_files;

    public function __construct(private readonly Codebase $codebase)
    {
        $this->wordpress_files = array_fill_keys([ Stubs::getWordPressFile(), ...Stubs::getOwnFiles() ], true);
    }

    public function findCallee(CallLike $call, ProjectFunction $caller): ProjectFunction|true|null
    {
        if ($call instanceof FuncCall && $call->name instanceof Name) {
            /** @var ?string $resolved_name null for a function of the namespace, or else the global one */
            $resolved_name = $call->name->getAttribute('resolvedName');
            /** @var string $namespaced_name */
            $namespaced_name = $resolved_name ?? $call->name->getAttribute('namespacedName');

            return $this->findFunction($namespaced_name, $caller->file)
                ?? ($resolved_name === null ? $this->findFunction($call->name->toString(), $caller->file) : null);
        }

        if ($call instanceof New_ && $call->class instanceof Name) {
            return $this->findMethodOfClass($call->class, '__construct', $caller, false);
        }

        if ($call instanceof StaticCall && $call->class instanceof Name && $call->name instanceof Identifier) {
            return $this->findMethodOfClass($call->class, $call->name->name, $caller, true);
        }

        if ($call instanceof MethodCall && $call->var instanceof Variable && $call->name instanceof Identifier) {
            $method = $call->name->name;
            $self = $this->getStorage($caller->self);

            return match ($call->var->name) {
                'this' => $self !== null && ($self->methods[strtolower($method)] ?? null)?->visibility === ClassLikeAnalyzer::VISIBILITY_PRIVATE
                    ? $this->findMethod($self, $method, $caller->static)
                    : $this->findOverridable($this->getStorage($caller->static), $method),
                'wpdb' => $this->findOverridable($this->getStorage('wpdb'), $method),
                default => null,
            };
        }

        return null;
    }

    public function findCallback(Expr $callback, string $file, ?string $namespace, ?string $class): ProjectFunction|true|null
    {
        $caller = new ProjectFunction($file, $callback->getStartFilePos(), '', $class, $class);
        if ($callback instanceof Expr\Closure || $callback instanceof Expr\ArrowFunction) {
            return $caller;
        }

        if ($callback instanceof CallLike) {
            return $callback->isFirstClassCallable() ? $this->findCallee($callback, $caller) : null;
        }

        $read = fn(Expr $name): string => HookName::readBeforeAnalysis($this->codebase, $name, $namespace, $class) ?? '';
        if ($callback instanceof Array_) {
            if (count($callback->items) !== 2) {
                return null;
            }

            [ $object, $method ] = [ $callback->items[0]->value, $callback->items[1]->value ];
            $storage = match (true) {
                $object instanceof Variable && $object->name === 'this', $object instanceof MagicConst\Class_ => $this->getStorage($class),
                $object instanceof New_ => $object->class instanceof Name ? $this->getClass($object->class, $caller) : null,
                default => $this->getStorage($read($object)),
            };

            return $this->findOverridable($storage, $read($method));
        }

        $parts = explode('::', $read($callback), 2);

        return isset($parts[1]) ? $this->findOverridable($this->getStorage($parts[0]), $parts[1]) : $this->findFunction($parts[0], $file);
    }

    public function findFunction(string $name, string $file): ProjectFunction|true|null
    {
        $function_id = strtolower(ltrim($name, '\\'));
        if ($function_id === '') {
            return null;
        }

        if (InternalCallMapHandler::inCallMap($function_id)) {
            return true;
        }

        try {
            return $this->locate($this->codebase->functions->getStorage(null, $function_id, $file, $file), null, null);
        } catch (\UnexpectedValueException|\InvalidArgumentException) {
            // the function is unknown, or this run does not scan the file ("psalm path/to/file.php")
            return null;
        }
    }

    private function findMethodOfClass(Name $class_name, string $method, ProjectFunction $caller, bool $keeps_this): ProjectFunction|true|null
    {
        $class = $this->getClass($class_name, $caller);

        return match (true) {
            $class === null => null,
            $class_name->toString() === 'static' => $this->findOverridable($class, $method),
            default => $this->findMethod($class, $method, $keeps_this && $class_name->isSpecialClassName() ? $caller->static : $class->name),
        };
    }

    /**
     * The method that `$this->method()` runs, unless a class that extends this one has its own.
     */
    private function findOverridable(?ClassLikeStorage $class, string $method): ProjectFunction|true|null
    {
        $method_id = $class?->declaring_method_ids[strtolower($method)] ?? null;

        return $class === null || $method_id === null || $this->isOverridden($class, $method_id, strtolower($method))
            ? null
            : $this->findMethod($class, $method, $class->name);
    }

    private function findMethod(ClassLikeStorage $class, string $method, ?string $static): ProjectFunction|true|null
    {
        $method_id = $class->declaring_method_ids[strtolower($method)] ?? null;
        if ($method_id === null) {
            // without a constructor nothing runs. Any other method is an unknown one, or __call() runs.
            return $method === '__construct' && $class->invalid_dependencies === [] ? true : null;
        }

        $declaring_class = $this->getStorage($method_id->fq_class_name);
        $storage = $declaring_class?->methods[$method_id->method_name] ?? null;

        // a method of a trait does not know what `self` and `parent` are
        return $declaring_class === null || $storage === null || $storage->abstract || $class->is_trait
            ? null
            : $this->locate($storage, $declaring_class->is_trait ? null : $declaring_class->name, $static);
    }

    private function isOverridden(ClassLikeStorage $class, MethodIdentifier $method_id, string $method): bool
    {
        foreach ($class->dependent_classlikes as $child_name => $_) {
            $child = $this->getStorage($child_name);
            if ($child === null || (string) ($child->declaring_method_ids[$method] ?? $method_id) !== (string) $method_id || $this->isOverridden($child, $method_id, $method)) {
                return true;
            }
        }

        return false;
    }

    private function getClass(Name $name, ProjectFunction $caller): ?ClassLikeStorage
    {
        /** @var ?string $resolved_name */
        $resolved_name = $name->getAttribute('resolvedName');

        return $this->getStorage(match ($name->toString()) {
            'static' => $caller->static,
            'self' => $caller->self,
            'parent' => $this->getStorage($caller->self)?->parent_class,
            default => $resolved_name,
        });
    }

    private function getStorage(?string $class): ?ClassLikeStorage
    {
        $provider = $this->codebase->classlike_storage_provider;
        $class = ltrim($class ?? '', '\\');

        return $provider->has($class) ? $provider->get($class) : null;
    }

    private function locate(FunctionLikeStorage $storage, ?string $self, ?string $static): ProjectFunction|true|null
    {
        $location = $storage->stmt_location;
        $scanner = $this->codebase->scanner;

        return match (true) {
            $location === null, $scanner->isBundledStubFile($location->file_path), isset($this->wordpress_files[$location->file_path]) => true,
            // the stub of another plugin hides what the function does
            $scanner->isStubFile($location->file_path) => null,
            default => new ProjectFunction($location->file_path, $location->raw_file_start, $storage->cased_name ?? '', $self, $static),
        };
    }
}
