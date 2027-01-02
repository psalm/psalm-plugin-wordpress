<?php

namespace Psalm\WordPressPlugin\Handler;

use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\Eval_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Include_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Global_;
use PhpParser\NodeFinder;
use Psalm\Codebase;
use Psalm\Internal\Codebase\InternalCallMapHandler;
use Psalm\IssueBuffer;
use Psalm\Plugin\EventHandler\AfterFunctionLikeAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterFunctionLikeAnalysisEvent;
use Psalm\Storage\MethodStorage;
use Psalm\WordPressPlugin\Hooks\CallArgument;
use Psalm\WordPressPlugin\Hooks\HookKind;
use Psalm\WordPressPlugin\Hooks\HookRegistry;
use Psalm\WordPressPlugin\Hooks\RequestCallbacks;
use Psalm\WordPressPlugin\Issue\MissingNonceCheck;
use Psalm\WordPressPlugin\Stubs;

/**
 * Reports the callbacks of `wp_ajax_*` and `admin_post_*` that change data without checking a nonce. It reads only the
 * body of the callback: a call of anything but WordPress and PHP can have the check, and a closure may never run.
 *
 * @internal
 */
final class NonceCheckHandler implements AfterFunctionLikeAnalysisInterface
{
    /**
     * Checks of a nonce, a token, a password or an origin, functions that load a template, call what a string or a hook
     * names or add a callback, and the callbacks of WordPress for its own requests, which have the check.
     */
    private const MAY_CHECK = '/^(wp_verify_nonce|wp_create_nonce|check_(admin|ajax)_referer|hash_(equals|hmac)|wp_hash|password_verify'
        . '|wp_verify_fast_hash|wp_authenticate|check_password_reset_key|wp_validate_user_request_key|rest_cookie_check_errors|is_allowed_http_origin'
        . '|load_template|locate_template|get_template_part|wp_check_password|wp_edit_theme_plugin_file|wp_autosave|media_upload_form_handler|rest_do_request|add_(action|filter))$|^(call_user_func|forward_static_call|do_action|apply_filters|do_shortcode|_?wp_ajax_)/';

    private const WRITE = '/^(update|delete)_((site|network|blog|user)_)?option$'
        . '|^(add|update|delete)_((post|user|term|comment|site)_)?meta(data)?(_by_key|_by_mid)?$'
        . '|^wp_(insert|update|delete|(un)?trash|publish)_(post|user|term|comment|attachment|category|nav_menu|link|site)$'
        . '|^wp_(create_(user|term|category)|set_password|set_(post|object)_(terms|tags|categories)|(add|remove)_object_terms|add_post_tags|set_comment_status|new_comment)$'
        . '|^wp_(update_nav_menu_item|update_custom_css_post|handle_upload|handle_sideload)$|^media_handle_(upload|sideload)$'
        . '|^(set|remove)_theme_mods?$|^(de)?activate_plugins?$|^delete_plugins$|^switch_theme$|^(add|remove)_role$/';

    #[\Override]
    public static function afterStatementAnalysis(AfterFunctionLikeAnalysisEvent $event): ?bool
    {
        $storage = $event->getFunctionlikeStorage();
        $statement = $event->getStmt();
        $source = $event->getStatementsSource();
        $id = match (true) {
            $storage instanceof MethodStorage => strtolower($storage->defining_fqcln . '::' . (string) $storage->cased_name),
            $statement instanceof Closure, $statement instanceof ArrowFunction => $source->getFilePath() . ':' . $statement->getStartFilePos(),
            default => strtolower((string) $storage->cased_name),
        };
        $hook_names = RequestCallbacks::findHooks($id);
        // the method of a child can have the check
        if ($hook_names === [] || $storage->location === null || ($storage instanceof MethodStorage && $storage->overridden_downstream)) {
            return null;
        }

        $codebase = $event->getCodebase();
        $wordpress = $codebase->file_storage_provider->get(Stubs::getWordPressFile())->functions;
        // WordPress checks the requests of its own hooks, such as wp_ajax_query-themes. A hook fired by its name is no request.
        $hook_names = array_filter($hook_names, static fn(string $hook_name): bool => ! isset($wordpress[strtr($hook_name, '-', '_')])
            && ! HookRegistry::wasCollectedAs($hook_name, HookKind::Action)
            && ! HookRegistry::wasCollectedAs($hook_name, HookKind::Filter));
        $hook_name = reset($hook_names);
        if ($hook_name === false || ! self::writesUnchecked($codebase, $statement->getStmts() ?? [], $wordpress)) {
            return null;
        }

        $check = str_starts_with($hook_name, 'wp_ajax_') ? 'check_ajax_referer()' : 'check_admin_referer()';
        IssueBuffer::accepts(
            new MissingNonceCheck(
                'The callback of "' . $hook_name . '" changes data without checking a nonce. '
                    . 'Another site can make a logged-in user send this request. Call ' . $check . ' first',
                $storage->location,
            ),
            $source->getSuppressedIssues(),
        );

        return null;
    }

    /**
     * Whether the code changes data, and nothing in it can be a check.
     *
     * @param array<Node> $statements
     * @param array<string, mixed> $wordpress the functions of WordPress by name
     */
    private static function writesUnchecked(Codebase $codebase, array $statements, array $wordpress): bool
    {
        $may_check = static fn(string $function): bool => preg_match(self::MAY_CHECK, $function) === 1
            || (! InternalCallMapHandler::inCallMap($function) && ! isset($wordpress[$function]));
        $finder = new NodeFinder();
        $writes = false;
        // array_filter( ...$args ) can call any function
        $calls = $finder->find($statements, static fn(Node $node): bool => $node instanceof CallLike || $node instanceof Include_ || $node instanceof Eval_ || $node instanceof FunctionLike || ($node instanceof Node\Arg && $node->unpack));
        // without "global $wpdb" it can be an object of the project
        $has_wpdb = $finder->findFirst($statements, static fn(Node $node): bool => $node instanceof Global_ && in_array('wpdb', array_column($node->vars, 'name'), true)) !== null;
        $wpdb_methods = $has_wpdb ? $codebase->classlike_storage_provider->get('wpdb')->methods : [];
        foreach ($calls as $call) {
            if ($call instanceof FuncCall && $call->name instanceof Name) {
                $name = RequestCallbacks::getFunctionName($codebase, $call->name);
                // array_filter( $ids, 'shop_can_delete' ) calls both functions
                $callback = preg_match('/^(array_(all|any|filter|find|find_key|map|reduce|walk|walk_recursive)|map_deep)$/', $name) === 1 ? CallArgument::find($call->args, $name === 'array_map' ? 0 : 1, 'callback') : null;
                if ($may_check($name) || ($callback !== null && $may_check($callback instanceof String_ ? strtolower($callback->value) : ''))) {
                    return false;
                }

                $is_write = preg_match(self::WRITE, $name) === 1;
            } elseif ($call instanceof MethodCall && $call->var instanceof Variable && $call->var->name === 'wpdb' && $call->name instanceof Identifier && isset($wpdb_methods[$call->name->toLowerString()])) {
                $name = $call->name->toLowerString();
                // the beginning of the query, also of the one in prepare(), says what it does
                $query = $name === 'query' ? CallArgument::find($call->args, 0, 'query') : null;
                if ($query instanceof MethodCall && $query->name instanceof Identifier && $query->name->toLowerString() === 'prepare') {
                    $query = CallArgument::find($query->args, 0, 'query');
                }
                while ($query instanceof Concat) {
                    $query = $query->left;
                }
                $sql = $query instanceof InterpolatedString ? ($query->parts[0] ?? null) : $query;
                $is_write = in_array($name, [ 'insert', 'update', 'delete', 'replace' ], true)
                    || (($sql instanceof String_ || $sql instanceof InterpolatedStringPart) && preg_match('/^\s*(insert|update|delete|replace|truncate|drop)\b/i', $sql->value) === 1);
            } else {
                return false;
            }

            // without a variable it is mostly a flag, such as update_option( 'shop_hint_seen', 1 )
            $writes = $writes || ($is_write && $finder->findFirstInstanceOf($call->args, Variable::class) !== null);
        }

        // a callback that doesn't read the request mostly refreshes a cache
        return $writes && $finder->findFirst($statements, static fn(Node $node): bool => $node instanceof Variable && in_array($node->name, [ '_GET', '_POST', '_REQUEST', '_FILES' ], true)) !== null;
    }
}
