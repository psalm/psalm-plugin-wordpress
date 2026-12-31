<?php

namespace Psalm\WordPressPlugin\Handler;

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

    /** The input is still a whole URL or path after them. */
    private const TRANSPARENT = 'base64_decode|esc_url|json_decode|rawurldecode|sanitize_text_field|stripslashes|trim|urldecode|wp_unslash';

    /** Other calls with the input that do not check what it holds. */
    private const NO_CHECK = 'array|elseif|empty|foreach|if|is_array|is_string|isset|return|while';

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
            && ! self::mayBeChecked($issue, $event->getCodebase()->getFileContents($issue->getFilePath()))
                ? null
                : false;
    }

    private static function isDirect(TaintedInput $issue, string $sink): bool
    {
        $labels = array_column($issue->journey, 'label');
        // $_SERVER is user input too, but a redirect to the REQUEST_URI or the referrer is common and rarely dangerous
        if (
            preg_match('/^\$_(GET|POST|REQUEST|COOKIE)\b/', $labels[0] ?? '') !== 1
            || end($labels) !== 'call to ' . $sink
        ) {
            return false;
        }

        foreach ($issue->journey as [ 'location' => $location, 'label' => $label, 'entry_path_type' => $path_type ]) {
            if (
                $location === null
                || $label === 'concat'
                || str_contains($path_type, 'property')
                || preg_match('/^(?!(' . self::TRANSPARENT . ')#).*#/', $label) === 1 // a parameter
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Psalm does not know which functions check a URL or a path. So any other call with the input counts as a check, if it
     * is in the same function before the sink: `in_array( $url, $urls, true )`, `wp_http_validate_url( $url )`.
     */
    private static function mayBeChecked(TaintedInput $issue, string $contents): bool
    {
        if (str_contains($contents, 'reject_unsafe_urls')) {
            return true;
        }

        $code = substr($contents, 0, $issue->code_location->raw_file_start);
        $code = substr($code, (int) strrpos($code, 'function '));

        $variables = [];
        foreach ($issue->journey as [ 'label' => $label ]) {
            if (preg_match('/^\$(?!_[A-Z]+$)/', $label) === 1) {
                $variables[] = preg_quote($label, '/');
            }
        }

        $transparent = '(?:' . self::TRANSPARENT . ')\s*\(';
        $no_check = '(?:' . self::TRANSPARENT . '|' . self::NO_CHECK . '|' . implode('|', array_keys(self::SINKS)) . ')\s*\(';

        return preg_match(
            '/\b(?!' . $no_check . ')\w+\s*\((?:' . $transparent . '|\(\w+\)|[^;{}()])*(?:' . implode('|', $variables) . ')(?!\w)/',
            $code,
        ) === 1;
    }
}
