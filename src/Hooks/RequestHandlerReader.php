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
use Psalm\WordPressPlugin\Issue\MissingCapabilityCheck;
use Psalm\WordPressPlugin\Issue\MissingNonceCheck;

/**
 * Reads what a callback and the functions of the project that it calls do.
 *
 * @internal
 */
final class RequestHandlerReader
{
    /** What getName() returns for a check. */
    private const CHECKS = [
        // of a nonce, a token or a password, often in a function of the project such as `verify_nonce()`
        MissingNonceCheck::class => '/^(?!\$|->|wp_(create_)?nonce).*(nonce|[cx]srf|token)|^check_(admin|ajax)_referer$|^hash_(equals|hmac)$|^wp_hash$'
            . '|^password_verify$|^wp_check_password$/i',
        // any look at the user, as users may change their own data without a capability, or a signed link
        MissingCapabilityCheck::class => '/current_?user|^user_can|^->(?!users$|usermeta$).*user|^(?-i:\$user_ID|\$userdata)$'
            . '|^(is_super_admin|is_user_logged_in|is_user_member_of_blog|wp_validate_auth_cookie|author_can|has_cap|edit_post)$'
            . '|^(hash_equals|hash_hmac|wp_hash)$/i',
    ];

    /** They call what a string or a hook names. The last one has the checks itself. */
    private const UNKNOWN_CALL = '/^(call_user_func|forward_static_call|do_action|apply_filters|rest_do_request|do_shortcode)|^wp_edit_theme_plugin_file$/i';

    private const WRITE = '/^(update|delete)_((site|network|blog|user)_)?option$'
        . '|^(add|update|delete)_((post|user|term|comment|site)_)?meta(data)?(_by_key|_by_mid)?$'
        . '|^wp_(insert|update|delete|(un)?trash|publish)_(post|user|term|comment|attachment|category|nav_menu|link|site)$'
        . '|^wp_(create_(user|term|category)|set_password|set_(post|object)_(terms|tags|categories)|(add|remove)_object_terms|add_post_tags|set_comment_status|new_comment)$'
        . '|^wp_(update_nav_menu_item|update_custom_css_post|handle_upload|handle_sideload)$|^media_handle_(upload|sideload)$'
        . '|^(set|remove)_theme_mods?$|^(de)?activate_plugins?$|^delete_plugins$|^switch_theme$|^(add|remove)_role$/';

    /** A getter that writes only stores what it found for the next time. */
    private const GETTER = '/(\b|_)(get|is|has|load|fetch)(_|[A-Z])|instance$/';

    public readonly FunctionResolver $resolver;

    private readonly NodeFinder $finder;

    /** @var array<string, array<Node\Stmt>> */
    private array $files = [];

    /** @var array<string, true> */
    private array $visited = [];

    /** @var non-empty-string */
    private string $check = self::CHECKS[MissingNonceCheck::class];

    public function __construct(private readonly Codebase $codebase)
    {
        $this->resolver = new FunctionResolver($codebase);
        $this->finder = new NodeFinder();
    }

    /**
     * Null if the callback has the check that the issue is about, or may have it in a call that can't be followed.
     *
     * @param key-of<self::CHECKS> $issue
     */
    public function writesData(ProjectFunction $callback, string $hook_name, string $issue): ?bool
    {
        $this->visited = [];
        $this->check = self::CHECKS[$issue];

        return $this->readFunction($callback, preg_match(self::GETTER, $hook_name) === 1);
    }

    /**
     * Whether one of these parts of a function looks at the user, or may do so in a call that can't be followed.
     *
     * @param list<Expr> $parts
     */
    public function mayLookAtUser(array $parts, ProjectFunction $function): bool
    {
        $this->visited = [];
        $this->check = self::CHECKS[MissingCapabilityCheck::class];

        return $this->readNodes($parts, $function, true) === null;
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

        return $node instanceof FunctionLike ? $this->readNodes($node->getStmts() ?? [], $function, $is_getter) : null;
    }

    /**
     * @param array<Node> $nodes
     */
    private function readNodes(array $nodes, ProjectFunction $function, bool $is_getter): ?bool
    {
        if ($this->finder->findFirst($nodes, fn(Node $node): bool => preg_match($this->check, self::getName($node)) === 1) !== null) {
            return null;
        }

        $writes = false;
        $calls = $this->finder->find($nodes, static fn(Node $node): bool => $node instanceof CallLike || $node instanceof Expr\Include_ || $node instanceof Expr\Eval_);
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
        $callee = preg_match(self::UNKNOWN_CALL, $name) === 1 ? null : $this->resolver->findCallee($call, $caller);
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

    public static function looksAtUser(CallLike $call): bool
    {
        return preg_match(self::CHECKS[MissingCapabilityCheck::class], self::getName($call)) === 1;
    }

    /**
     * The name of a called function or method without the namespace or an alias, of a variable after `$`, or of a property
     * after `->`. Empty for other nodes, and if the code does not name it.
     */
    public static function getName(Node $node): string
    {
        $name = $node instanceof FuncCall || $node instanceof MethodCall || $node instanceof StaticCall || $node instanceof Variable
            || $node instanceof Expr\PropertyFetch || $node instanceof Expr\StaticPropertyFetch ? $node->name : null;
        if ($name instanceof Name) {
            /** @var string $resolved_name */
            $resolved_name = $name->getAttribute('resolvedName') ?? $name->toString();

            return substr((string) strrchr('\\' . $resolved_name, '\\'), 1);
        }

        $name = $name instanceof Identifier ? $name->name : $name;

        return match (true) {
            ! is_string($name) => '',
            $node instanceof CallLike => $name,
            default => ($node instanceof Variable ? '$' : '->') . $name,
        };
    }
}
