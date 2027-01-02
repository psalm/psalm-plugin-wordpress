<?php

namespace Psalm\WordPressPlugin\Handler;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\Cast;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar as ScalarNode;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use Psalm\CodeLocation;
use Psalm\IssueBuffer;
use Psalm\NodeTypeProvider;
use Psalm\Plugin\EventHandler\AfterMethodCallAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterMethodCallAnalysisEvent;
use Psalm\Type\Atomic\Scalar;
use Psalm\Type\Atomic\TNull;
use Psalm\Type\Union;
use Psalm\WordPressPlugin\Issue\PlaceholderMismatch;

/**
 * Reports the calls of wpdb::prepare() whose number of values makes WordPress not run the query.
 *
 * @internal
 */
final class WpdbPrepareHandler implements AfterMethodCallAnalysisInterface
{
    /** Stands for a part of the query that Psalm does not know. */
    private const UNKNOWN = "\0";

    #[\Override]
    public static function afterMethodCallAnalysis(AfterMethodCallAnalysisEvent $event): void
    {
        $call = $event->getExpr();
        if ($event->getDeclaringMethodId() !== 'wpdb::prepare' || $call->isFirstClassCallable()) {
            return;
        }

        $args = $call->getArgs();
        foreach ($args as $arg) {
            if ($arg->unpack || $arg->name !== null) {
                return;
            }
        }

        if ($args === []) {
            return;
        }

        $source = $event->getStatementsSource();
        $message = self::getMessage($args[0]->value, array_slice($args, 1), $source->getNodeTypeProvider());
        if ($message !== null) {
            IssueBuffer::accepts(new PlaceholderMismatch($message, new CodeLocation($source, $call)), $source->getSuppressedIssues());
        }
    }

    /**
     * @param array<Arg> $args the arguments after the query
     * @return ?string why WordPress does not run the query, null if it may run it
     */
    private static function getMessage(Expr $query, array $args, NodeTypeProvider $types): ?string
    {
        $text = self::getText($query, $types);
        [$placeholders, $highest_number] = self::countPlaceholders($text);
        $values = $placeholders === 0 ? null : self::countValues($args, $types);
        if ($values === null) {
            return null;
        }

        $known = ! str_contains($text, self::UNKNOWN);
        // one array for one placeholder has to hold exactly one value, but an unknown part can add placeholders
        $wrong_array = $known && $placeholders === 1 && $values !== 1 && count($args) === 1 && $args[0]->value instanceof Array_;
        // numbered placeholders such as "%1$s" can use a value twice
        $too_few = $values < $placeholders && ($highest_number === 0 || $values < $highest_number);
        if (! $wrong_array && ! $too_few) {
            return null;
        }

        $passed = match ($values) {
            0 => 'no value is',
            1 => '1 value is',
            default => "$values values are",
        };

        return 'The query has ' . ($known ? '' : 'at least ') . $placeholders . ($placeholders === 1 ? ' placeholder' : ' placeholders')
            . ", but $passed passed, so WordPress does not run it" . ($args === [] ? ' (write a literal % as %%)' : '');
    }

    /** Null also if Psalm can be wrong: calls and properties change what it has inferred, and docblocks can lie. */
    private static function getReliableType(Expr $expr, NodeTypeProvider $types): ?Union
    {
        if (! $expr instanceof Variable && ! $expr instanceof ClassConstFetch && ! $expr instanceof ConstFetch) {
            return null;
        }

        $type = $types->getType($expr);
        if ($type === null || $type->by_ref || $type->from_docblock || $type->kind_from_docblock) {
            return null;
        }

        foreach ($type->getAtomicTypes() as $atomic) {
            if ($atomic->from_docblock) {
                return null;
            }
        }

        return $type;
    }

    private static function getText(Expr $expr, NodeTypeProvider $types): string
    {
        if ($expr instanceof String_) {
            return $expr->value;
        }

        if ($expr instanceof Concat) {
            return self::getText($expr->left, $types) . self::getText($expr->right, $types);
        }

        if ($expr instanceof InterpolatedString) {
            $text = '';
            foreach ($expr->parts as $part) {
                $text .= $part instanceof InterpolatedStringPart ? $part->value : self::getText($part, $types);
            }

            return $text;
        }

        $type = self::getReliableType($expr, $types);

        return $type?->isSingleStringLiteral() === true ? $type->getSingleStringLiteral()->value : self::UNKNOWN;
    }

    /**
     * Counts with the regular expressions of wpdb::prepare(). Both are 0 if an unknown part can remove a placeholder.
     *
     * @return array{int, int} the number of placeholders and the highest number at the start of one
     * @psalm-pure
     */
    private static function countPlaceholders(string $query): array
    {
        $format = '(?:[1-9][0-9]*[$])?[-+0-9]*(?: |0|\'.)?[-+0-9]*(?:\.[0-9]+)?';
        $query = str_replace([ "'%s'", '"%s"' ], '%s', $query);
        // next to a "%", an unknown part can escape it, be escaped by it, or be padding or empty and change what follows
        if (preg_match('/\x00%|%[-+0-9$]*\'?\x00/', $query) === 1) {
            return [ 0, 0 ];
        }

        $query = (string) preg_replace("/%(?:%|$|(?!($format)?[sdfFi]))/", '%%\\1', $query);
        preg_match_all("/(^|[^%]|(?:%%)+)(%(?:$format)?[sdfFi])/", $query, $matches, PREG_SET_ORDER);

        $count = 0;
        $highest_number = 0;
        foreach ($matches as [, $before, $placeholder]) {
            // "%%%f" is not a placeholder for WordPress
            if (! str_ends_with($placeholder, 'f') || ! str_ends_with($before, '%')) {
                ++$count;
            }

            $highest_number = max($highest_number, (int) substr($placeholder, 1));
        }

        return [ $count, $highest_number ];
    }

    /** @param array<Arg> $args the arguments after the query */
    private static function countValues(array $args, NodeTypeProvider $types): ?int
    {
        if (count($args) !== 1) {
            return count($args);
        }

        $value = $args[0]->value;
        if ($value instanceof Array_) {
            foreach ($value->items as $item) {
                // an unpacked item can be many values, and items with the same key are one
                if ($item->unpack || $item->key !== null) {
                    return null;
                }
            }

            return count($value->items);
        }

        // never an array, whatever Psalm infers
        if (
            $value instanceof ScalarNode || $value instanceof Concat
            || ($value instanceof Cast && ! $value instanceof Cast\Array_ && ! $value instanceof Cast\Object_)
        ) {
            return 1;
        }

        // a single array is the list of the values, so only a type that can't be one counts as a value
        $type = self::getReliableType($value, $types);
        foreach ($type?->getAtomicTypes() ?? [] as $atomic) {
            if (! $atomic instanceof Scalar && ! $atomic instanceof TNull) {
                return null;
            }
        }

        return $type === null ? null : 1;
    }
}
