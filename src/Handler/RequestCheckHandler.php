<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\IssueBuffer;
use Psalm\Plugin\EventHandler\AfterCodebasePopulatedInterface;
use Psalm\Plugin\EventHandler\AfterFunctionLikeAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterCodebasePopulatedEvent;
use Psalm\Plugin\EventHandler\Event\AfterFunctionLikeAnalysisEvent;
use Psalm\WordPressPlugin\Hooks\RequestHandlers;
use Psalm\WordPressPlugin\Issue\MissingCapabilityCheck;
use Psalm\WordPressPlugin\Issue\MissingNonceCheck;

/**
 * Reports the callbacks of `wp_ajax_*` and `admin_post_*` that change data without checking a nonce or the user.
 *
 * @internal
 */
final class RequestCheckHandler implements AfterCodebasePopulatedInterface, AfterFunctionLikeAnalysisInterface
{
    /** @var array<class-string, array<string, string>> the hooks by issue, and by file and position of the callback */
    private static array $unchecked = [];

    /**
     * Runs after HookCollector and before the workers are forked, so the result is the same for any number of threads.
     */
    #[\Override]
    public static function afterCodebasePopulated(AfterCodebasePopulatedEvent $event): void
    {
        self::$unchecked = RequestHandlers::takeUnchecked($event->getCodebase());
    }

    #[\Override]
    public static function afterStatementAnalysis(AfterFunctionLikeAnalysisEvent $event): ?bool
    {
        $storage = $event->getFunctionlikeStorage();
        [ $location, $statement ] = [ $storage->location, $storage->stmt_location ];
        if ($location === null || $statement === null) {
            return null;
        }

        $key = $statement->file_path . ':' . $statement->raw_file_start;
        $suppressed_issues = $event->getStatementsSource()->getSuppressedIssues();
        $start = 'The callback of "%s" changes data, but neither it nor a function it calls checks ';
        $hook_name = self::$unchecked[MissingNonceCheck::class][$key] ?? null;
        if ($hook_name !== null) {
            $check = str_starts_with($hook_name, 'wp_ajax_') ? 'check_ajax_referer()' : 'check_admin_referer()';
            $message = sprintf($start, $hook_name) . 'a nonce. Another site can make a logged-in user send this request. Call ' . $check . ' first';
            IssueBuffer::accepts(new MissingNonceCheck($message, $location), $suppressed_issues);
        }

        $hook_name = self::$unchecked[MissingCapabilityCheck::class][$key] ?? null;
        if ($hook_name !== null) {
            $message = sprintf($start, $hook_name) . 'what the user may do. A nonce does not replace that check. Call current_user_can() first';
            IssueBuffer::accepts(new MissingCapabilityCheck($message, $location), $suppressed_issues);
        }

        return null;
    }
}
