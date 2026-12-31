<?php

namespace Psalm\WordPressPlugin\Handler;

use PhpParser\Node;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Function_;
use PhpParser\NodeFinder;
use Psalm\Codebase;
use Psalm\Issue\TaintedInput;
use Psalm\Plugin\EventHandler\AfterCodebasePopulatedInterface;
use Psalm\Plugin\EventHandler\BeforeAddIssueInterface;
use Psalm\Plugin\EventHandler\Event\AfterCodebasePopulatedEvent;
use Psalm\Plugin\EventHandler\Event\BeforeAddIssueEvent;
use Psalm\Type\TaintKind;

/**
 * Reports user input that is the first argument of a dangerous WordPress function.
 *
 * Only as a whole, and not through a parameter or a property: in real plugins almost every other flow into these
 * functions is wrong. The input is the ID in `$this->api_url . '/orders/' . $id`, or Psalm mixes the calls of a helper
 * or the objects of a class.
 *
 * @internal
 */
final class TaintSinkHandler implements AfterCodebasePopulatedInterface, BeforeAddIssueInterface
{
    private const SINKS = [
        'load_template' => TaintKind::INPUT_INCLUDE,
        'maybe_unserialize' => TaintKind::INPUT_UNSERIALIZE,
        'wp_delete_file' => TaintKind::INPUT_FILE,
        'wp_redirect' => TaintKind::INPUT_REDIRECT,
        'wp_remote_get' => TaintKind::INPUT_SSRF,
        'wp_remote_head' => TaintKind::INPUT_SSRF,
        'wp_remote_post' => TaintKind::INPUT_SSRF,
        'wp_remote_request' => TaintKind::INPUT_SSRF,
    ];

    /** The input is still a whole URL or path after them, and they check nothing. */
    private const TRANSPARENT = [
        'base64_decode', 'esc_url', 'json_decode', 'rawurldecode', 'sanitize_text_field', 'stripslashes', 'trim', 'urldecode',
        'wp_unslash',
    ];

    private const CHECKS = [ 'validate_file', 'wp_http_validate_url', 'wp_validate_redirect' ];

    #[\Override]
    public static function afterCodebasePopulated(AfterCodebasePopulatedEvent $event): void
    {
        // not in stubs/taint.php: a declaration there would replace the types of wordpress-stubs, which are long
        $functions = $event->getCodebase()->functions->getAllStubbedFunctions();
        foreach (array_intersect_key($functions, self::SINKS) as $name => $storage) {
            if (isset($storage->params[0])) {
                $storage->params[0]->sinks |= self::SINKS[$name];
            }
        }
    }

    #[\Override]
    public static function beforeAddIssue(BeforeAddIssueEvent $event): ?bool
    {
        $issue = $event->getIssue();
        if (
            ! $issue instanceof TaintedInput
            // the path ends with the parameter of the sink, which the journey does not have
            || preg_match('/ -> (\w+)#1\b[^>]*$/', $issue->journey_text, $matches) !== 1
            || ! isset(self::SINKS[$matches[1]])
        ) {
            return null;
        }

        return self::isDirect($issue, $matches[1])
            && ! self::mayBeChecked($issue, $event->getCodebase())
                ? null
                : false;
    }

    private static function isDirect(TaintedInput $issue, string $sink): bool
    {
        $labels = array_column($issue->journey, 'label');
        // $_SERVER is user input too, but a redirect to the REQUEST_URI or the referrer is common and rarely dangerous.
        // mayBeChecked() compares the key, and Psalm writes only such simple ones always in the same way.
        if (
            preg_match('/^\$_(GET|POST|REQUEST|COOKIE)\[\'[a-z_][\w-]*\'\]$/i', $labels[1] ?? '') !== 1
            || end($labels) !== 'call to ' . $sink
        ) {
            return false;
        }

        foreach ($issue->journey as [ 'location' => $location, 'label' => $label, 'entry_path_type' => $path_type ]) {
            if (
                $location === null
                || $label === 'concat'
                || str_contains($path_type, 'property')
                || (str_contains($label, '#') && ! in_array(strstr($label, '#', true), self::TRANSPARENT, true)) // a parameter
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Psalm does not know which functions check a URL or a path. So any other call with the input counts as a check, if it
     * is in the same function before the sink: `in_array( $url, $urls, true )`. The checks of WordPress count with any
     * argument, as it can be a copy of the input.
     */
    private static function mayBeChecked(TaintedInput $issue, Codebase $codebase): bool
    {
        $file_path = $issue->getFilePath();
        if (str_contains($codebase->getFileContents($file_path), 'reject_unsafe_urls')) {
            return true;
        }

        $finder = new NodeFinder();
        $labels = array_column($issue->journey, 'label');
        $variables = array_slice($labels, 1);
        $position = $issue->code_location->raw_file_start;
        $statements = $codebase->getStatementsForFile($file_path);

        $function = $finder->findFirst($statements, static fn(Node $node): bool => ($node instanceof Function_ || $node instanceof ClassMethod)
            && $node->getStartFilePos() < $position && $node->getEndFilePos() > $position);

        $is_input = static fn(Node $node): bool => match (true) {
            $node instanceof Variable => is_string($node->name) && in_array('$' . $node->name, $variables, true),
            // not every `$_GET['nonce']`, only the key that goes to the sink
            $node instanceof ArrayDimFetch => $node->var instanceof Variable && is_string($node->var->name) && in_array(
                '$' . $node->var->name . ($node->dim instanceof String_ ? "['{$node->dim->value}']" : ''),
                $labels,
                true,
            ),
            default => false,
        };

        $no_checks = [ 'is_array', 'is_string', ...self::TRANSPARENT, ...array_keys(self::SINKS) ];

        return $finder->findFirst($function ?? $statements, static fn(Node $node): bool => $node instanceof CallLike
            && $node->getStartFilePos() < $position
            && (in_array(self::getFunctionName($node), self::CHECKS, true)
                || (! in_array(self::getFunctionName($node), $no_checks, true) && $finder->findFirst($node->getRawArgs(), $is_input) !== null))) !== null;
    }

    private static function getFunctionName(CallLike $call): ?string
    {
        return $call instanceof FuncCall && $call->name instanceof Name ? $call->name->toLowerString() : null;
    }
}
