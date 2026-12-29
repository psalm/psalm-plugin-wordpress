<?php

namespace Psalm\WordPressPlugin\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psalm\Type;
use Psalm\WordPressPlugin\Hooks\HookKind;
use Psalm\WordPressPlugin\Hooks\HookRegistry;

#[CoversClass(HookRegistry::class)]
final class HookRegistryTest extends TestCase
{
    protected function setUp(): void
    {
        HookRegistry::reset();
    }

    protected function tearDown(): void
    {
        HookRegistry::reset();
    }

    #[Test]
    public function finds_a_pattern_that_was_added_after_a_lookup(): void
    {
        HookRegistry::register('acme_{$event}', HookKind::Action, [], false);
        self::assertNull(HookRegistry::find('shop_paid', HookKind::Action));

        HookRegistry::register('shop_{$event}', HookKind::Action, [ Type::getInt() ], false);
        self::assertCount(1, HookRegistry::find('shop_paid', HookKind::Action)->types ?? []);

        HookRegistry::reset();
        self::assertNull(HookRegistry::find('shop_paid', HookKind::Action));
    }

    #[Test]
    public function the_longest_pattern_wins(): void
    {
        HookRegistry::register('acme_{$event}', HookKind::Filter, [ Type::getInt() ], false);
        HookRegistry::register('acme_order_{$long_variable_name}', HookKind::Filter, [ Type::getString() ], false);
        HookRegistry::register('acme_{$very_long_variable_name}_x', HookKind::Filter, [ Type::getBool() ], false);

        self::assertSame('string', (string) (HookRegistry::find('acme_order_paid', HookKind::Filter)->types[0] ?? null));
        self::assertSame('string', (string) (HookRegistry::find('acme_order_paid_x', HookKind::Filter)->types[0] ?? null));
        self::assertSame('int', (string) (HookRegistry::find('acme_paid', HookKind::Filter)->types[0] ?? null));
    }
}
