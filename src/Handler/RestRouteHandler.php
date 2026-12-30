<?php

namespace Psalm\WordPressPlugin\Handler;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Scalar\String_;
use Psalm\CodeLocation;
use Psalm\IssueBuffer;
use Psalm\Plugin\EventHandler\AfterEveryFunctionCallAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterEveryFunctionCallAnalysisEvent;
use Psalm\WordPressPlugin\Hooks\CallArgument;
use Psalm\WordPressPlugin\Issue\MissingPermissionCallback;

/**
 * Reports the endpoints of `register_rest_route()` without the `permission_callback` that WordPress requires.
 *
 * It reads only arrays written in the call: the type of a variable can lack a key that was added by reference.
 *
 * @internal
 */
final class RestRouteHandler implements AfterEveryFunctionCallAnalysisInterface
{
    #[\Override]
    public static function afterEveryFunctionCallAnalysis(AfterEveryFunctionCallAnalysisEvent $event): void
    {
        $args = $event->getFunctionId() === 'register_rest_route' ? CallArgument::find($event->getExpr()->args, 2, 'args') : null;
        if (! $args instanceof Array_) {
            return;
        }

        // the array is an endpoint, or a list of them next to options such as "schema"
        [, $list] = self::getItems($args);
        $source = $event->getStatementsSource();
        foreach ($list ?: [ $args ] as $endpoint) {
            [$options] = self::getItems($endpoint);
            if (! isset($options['callback']) || isset($options['permission_callback'])) {
                continue;
            }

            IssueBuffer::accepts(
                new MissingPermissionCallback(
                    'The REST endpoint has no "permission_callback", so WordPress does not check who calls it. Pass a callback that checks the permission, or "__return_true" if it is public on purpose',
                    new CodeLocation($source, $endpoint),
                ),
                $source->getSuppressedIssues(),
            );
        }
    }

    /**
     * @return array{array<string, true>, list<Expr>} the string keys and the values without a key, both empty if a key is unknown
     *
     * @psalm-mutation-free
     */
    private static function getItems(Expr $array): array
    {
        $keys = [];
        $list = [];
        foreach ($array instanceof Array_ ? $array->items : [] as $item) {
            if ($item->key instanceof String_ && ! is_numeric($item->key->value)) {
                $keys[$item->key->value] = true;
            } elseif ($item->key === null && ! $item->unpack) {
                $list[] = $item->value;
            } else {
                return [ [], [] ];
            }
        }

        return [ $keys, $list ];
    }
}
