<?php

namespace Psalm\WordPressPlugin\Hooks;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use Psalm\Codebase;

/**
 * Reads what a callback and the functions of the project that it calls do.
 *
 * @internal
 */
final class RequestHandlerReader
{
    /**
     * Checks of a nonce, a token or a password, often in a function of the project such as `verify_nonce()`. The last ones
     * call what a string or a hook names.
     */
    private const MAY_CHECK = '/^(?!wp_(create_)?nonce).*(nonce|[cx]srf|token)|^check_(admin|ajax)_referer$|^hash_(equals|hmac)$|^wp_hash$'
        . '|^password_verify$|^wp_check_password$|^wp_edit_theme_plugin_file$'
        . '|^(call_user_func|forward_static_call|do_action|apply_filters|rest_do_request|do_shortcode)/i';

    private const WRITE = '/^(update|delete)_((site|network|blog|user)_)?option$'
        . '|^(add|update|delete)_((post|user|term|comment|site)_)?meta(data)?(_by_key|_by_mid)?$'
        . '|^wp_(insert|update|delete|(un)?trash|publish)_(post|user|term|comment|attachment|category|nav_menu|link|site)$'
        . '|^wp_(create_(user|term|category)|set_password|set_(post|object)_(terms|tags|categories)|(add|remove)_object_terms|add_post_tags|set_comment_status|new_comment)$'
        . '|^wp_(update_nav_menu_item|update_custom_css_post|handle_upload|handle_sideload)$|^media_handle_(upload|sideload)$'
        . '|^(set|remove)_theme_mods?$|^(de)?activate_plugins?$|^delete_plugins$|^switch_theme$|^(add|remove)_role$/';

    /** A getter that writes only stores what it found for the next time. */
    private const GETTER = '/(\b|_)(get|is|has|load|fetch)(_|[A-Z])|instance$/';

    private readonly FunctionResolver $resolver;

    private readonly NodeFinder $finder;

    /** @var array<string, array<Node\Stmt>> */
    private array $files = [];

    /** @var array<string, true> */
    private array $visited = [];

    public function __construct(private readonly Codebase $codebase)
    {
        $this->resolver = new FunctionResolver($codebase);
        $this->finder = new NodeFinder();
    }

    /**
     * Null if the callback checks a nonce, or may do so in a call that can't be followed.
     */
    public function writesData(ProjectFunction $callback, string $hook_name): ?bool
    {
        $this->visited = [];

        return $this->readFunction($callback, preg_match(self::GETTER, $hook_name) === 1);
    }

    private function readFunction(ProjectFunction $function, bool $is_getter): ?bool
    {
        $is_getter = $is_getter || preg_match(self::GETTER, $function->name) === 1;
        $key = $function->getKey() . ' ' . ($function->static ?? '') . ($is_getter ? ' getter' : '');
        if (isset($this->visited[$key])) {
            return false;
        }

        $this->visited[$key] = true;
        $this->files[$function->file] ??= $this->codebase->getStatementsForFile($function->file);
        $node = $this->finder->findFirst(
            $this->files[$function->file],
            static fn(Node $node): bool => $node instanceof FunctionLike && $node->getStartFilePos() === $function->position,
        );
        if (! $node instanceof FunctionLike) {
            return null;
        }

        $writes = false;
        $calls = $this->finder->find($node->getStmts() ?? [], static fn(Node $node): bool => $node instanceof CallLike || $node instanceof Expr\Include_ || $node instanceof Expr\Eval_);
        foreach ($calls as $call) {
            $call_writes = $call instanceof CallLike ? $this->readCall($call, $function, $is_getter) : $this->readInclude($call);
            if ($call_writes === null) {
                return null;
            }

            $writes = $writes || $call_writes;
        }

        return $writes;
    }

    private function readCall(CallLike $call, ProjectFunction $caller, bool $is_getter): ?bool
    {
        $name = self::getName($call);
        $callee = preg_match(self::MAY_CHECK, $name) === 1 ? null : $this->resolver->findCallee($call, $caller);
        if ($callee instanceof ProjectFunction) {
            return $this->readFunction($callee, $is_getter);
        }

        // the callbacks of WordPress for its own requests have the check
        return $callee === null || preg_match('/^_?wp_ajax_/', $name) === 1 ? null : ! $is_getter && $this->isWrite($call, $name);
    }

    /**
     * The files of WordPress only declare functions.
     */
    private function readInclude(Node $include): ?bool
    {
        $is_wordpress = static fn(Node $node): bool => ($node instanceof Expr\ConstFetch && $node->name->toString() === 'WPINC')
            || ($node instanceof Expr\BinaryOp\Concat && $node->left instanceof Expr\ConstFetch && $node->left->name->toString() === 'ABSPATH'
                && $node->right instanceof String_ && preg_match('~^/?wp-(admin|includes)/~', $node->right->value) === 1);

        return $this->finder->findFirst($include, $is_wordpress) === null ? null : false;
    }

    private function isWrite(CallLike $call, string $name): bool
    {
        if ($call instanceof MethodCall && $call->var instanceof Variable && $call->var->name === 'wpdb') {
            $sql = $name === 'query' ? $this->finder->findFirst($call->args, static fn(Node $node): bool => $node instanceof String_ || $node instanceof InterpolatedStringPart) : null;

            return in_array($name, [ 'insert', 'update', 'delete', 'replace' ], true)
                || (($sql instanceof String_ || $sql instanceof InterpolatedStringPart) && preg_match('/^\s*(insert|update|delete|replace|truncate|drop)\b/i', $sql->value) === 1);
        }

        return $call instanceof FuncCall && preg_match(self::WRITE, $name) === 1 && ! $this->setsFlag($call, $name);
    }

    /**
     * Whether an option, or a value of a user, gets a fixed value: a notice was dismissed, a table is installed.
     */
    private function setsFlag(FuncCall $call, string $name): bool
    {
        if (preg_match('/^(add|update|delete)_(?:(?:site_)?option|((?:network|blog|user)_option|user_meta))$/', $name, $parts) !== 1) {
            return false;
        }

        $is_delete = $parts[1] === 'delete';
        $value = CallArgument::find($call->args, ($is_delete ? 0 : 1) + (isset($parts[2]) ? 1 : 0), $is_delete ? 'option' : 'value');

        return $value !== null && $this->finder->findFirst($value, static fn(Node $node): bool => $node instanceof Variable
            || $node instanceof Expr\StaticPropertyFetch
            || ($node instanceof CallLike && preg_match('/^(current_time|(gm|wp_)?date|(strto)?time)$/', self::getName($node)) !== 1)) === null;
    }

    /**
     * The name of the function or method without the namespace or an alias, empty if the code does not name it.
     */
    public static function getName(CallLike $call): string
    {
        $name = $call instanceof FuncCall || $call instanceof MethodCall || $call instanceof StaticCall ? $call->name : null;
        if ($name instanceof Name) {
            /** @var string $resolved_name */
            $resolved_name = $name->getAttribute('resolvedName') ?? $name->toString();

            return substr((string) strrchr('\\' . $resolved_name, '\\'), 1);
        }

        return $name instanceof Identifier ? $name->name : '';
    }
}
