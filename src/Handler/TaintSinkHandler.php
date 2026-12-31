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

    /** Psalm does not see that these make the input safe, so a file with one of them gets no report of the kind. */
    private const CHECKS = [
        TaintKind::INPUT_FILE => '/\bvalidate_file\b/i',
        TaintKind::INPUT_INCLUDE => '/\bvalidate_file\b/i',
        TaintKind::INPUT_REDIRECT => '/\bwp_validate_redirect\b/i',
        TaintKind::INPUT_SSRF => '/\b(wp_http_validate_url|reject_unsafe_urls)\b/i',
    ];

    /** The input is still a whole URL or path after them. */
    private const TRANSPARENT = [
        'base64_decode', 'esc_url', 'json_decode', 'rawurldecode', 'sanitize_text_field', 'stripslashes', 'trim', 'urldecode',
        'wp_unslash',
    ];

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
        if (! $issue instanceof TaintedInput || $issue->journey === []) {
            return null;
        }

        $label = $issue->journey[array_key_last($issue->journey)]['label'];
        $taint = str_starts_with($label, 'call to ') ? self::SINKS[substr($label, strlen('call to '))] ?? null : null;
        if ($taint === null) {
            return null;
        }

        $is_checked = isset(self::CHECKS[$taint])
            && preg_match(self::CHECKS[$taint], $event->getCodebase()->getFileContents($issue->getFilePath())) === 1;

        return ! $is_checked && self::isDirect($issue) ? null : false;
    }

    private static function isDirect(TaintedInput $issue): bool
    {
        // not $_SERVER: an attacker can hardly choose the REQUEST_URI or the referrer that a site redirects to
        if (preg_match('/^\$_(GET|POST|REQUEST|COOKIE)\b/', $issue->journey[0]['label'] ?? '') !== 1) {
            return false;
        }

        foreach ($issue->journey as [ 'location' => $location, 'label' => $label ]) {
            if (
                $location === null // a property
                || $label === 'concat'
                || (str_contains($label, '#') && ! in_array(strstr($label, '#', true), self::TRANSPARENT, true)) // a parameter
            ) {
                return false;
            }
        }

        return true;
    }
}
