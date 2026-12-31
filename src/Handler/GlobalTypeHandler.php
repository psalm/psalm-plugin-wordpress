<?php

namespace Psalm\WordPressPlugin\Handler;

use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\Global_;
use Psalm\Plugin\EventHandler\AfterStatementAnalysisInterface;
use Psalm\Plugin\EventHandler\BeforeFileAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterStatementAnalysisEvent;
use Psalm\Plugin\EventHandler\Event\BeforeFileAnalysisEvent;

/**
 * Nothing enforces the types of globals, and WordPress itself checks `isset( $wpdb )`. Psalm's config can't say that a
 * type is only as sure as a docblock.
 *
 * @internal
 */
final class GlobalTypeHandler implements BeforeFileAnalysisInterface, AfterStatementAnalysisInterface
{
    /** @var array<string, string> the globals that the plugin has added to the config, by their names */
    public static array $globals = [];

    #[\Override]
    public static function beforeAnalyzeFile(BeforeFileAnalysisEvent $event): void
    {
        // an included file runs in the scope of the includer, which may hold values of its own
        $source = $event->getStatementsSource();
        if ($source->getFilePath() === $source->getRootFilePath()) {
            $context = $event->getFileContext();
            foreach (self::$globals as $name => $_) {
                $context->vars_in_scope[$name] = $context->vars_in_scope[$name]->setFromDocblock();
            }
        }
    }

    #[\Override]
    public static function afterStatementAnalysis(AfterStatementAnalysisEvent $event): ?bool
    {
        $stmt = $event->getStmt();
        $context = $event->getContext();
        // at file scope, `global` keeps what the variable holds
        if ($stmt instanceof Global_ && ! $context->is_global) {
            foreach ($stmt->vars as $var) {
                $name = $var instanceof Variable && is_string($var->name) ? '$' . $var->name : '';
                if (isset(self::$globals[ $name ])) {
                    $context->vars_in_scope[$name] = $context->vars_in_scope[$name]->setFromDocblock();
                }
            }
        }

        return null;
    }
}
