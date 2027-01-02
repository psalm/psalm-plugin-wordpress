<?php

namespace Psalm\WordPressPlugin\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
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

    #[Test]
    public function spellings_of_a_pattern_share_only_what_they_have_in_common(): void
    {
        $types = static fn(string $name, HookKind $kind): array => array_map(strval(...), HookRegistry::find($name, $kind)->types ?? []);
        $declarations = [ [ 'acme_{$slot}', HookKind::Action, 'int' ], [ 'acme_{$area}', HookKind::Filter, 'string' ] ];
        foreach ([ $declarations, array_reverse($declarations) ] as $order) {
            HookRegistry::reset();
            foreach ($order as [ $name, $kind, $type ]) {
                HookRegistry::register($name, $kind, [ Type::parseString($type), Type::getBool() ], $kind === HookKind::Filter);
            }

            foreach ([ 'acme_{$slot}', 'acme_{$this->panel->slot}' ] as $name) {
                self::assertSame([ 'int', 'bool' ], $types($name, HookKind::Action));
            }
            foreach ([ 'acme_{$area}', 'acme_{$location}', 'acme_sidebar' ] as $name) {
                self::assertSame([ 'mixed', 'bool' ], $types($name, HookKind::Action));
            }
            self::assertSame([ 'string', 'bool' ], $types('acme_{$area}', HookKind::Filter));
            foreach ([ 'acme_{$slot}', 'acme_{$this->panel->slot}', 'acme_{$location}', 'acme_sidebar' ] as $name) {
                self::assertSame([ 'mixed', 'bool' ], $types($name, HookKind::Filter));
                self::assertFalse(HookRegistry::find($name, HookKind::Filter)?->isDeprecated);
            }
        }
    }

    #[Test]
    public function a_deprecation_by_the_project_is_for_all_spellings_of_a_pattern(): void
    {
        HookRegistry::addDeprecatedByProject('acme_{$status}');
        self::assertTrue(HookRegistry::isDeprecatedByProject('acme_{$order->status}'));
        self::assertFalse(HookRegistry::isDeprecatedByProject('acme_{$status}_paid'));
    }

    #[Test]
    public function only_the_status_transition_of_the_core_has_unknown_arguments(): void
    {
        HookRegistry::register('{$old_status}_to_{$new_status}', HookKind::Action, [ Type::getInt() ], false);
        self::assertSame([], HookRegistry::find('add_to_cart', HookKind::Action)?->types);

        HookRegistry::reset();
        HookRegistry::register('{$old_status}_to_{$new_status}', HookKind::Filter, [ Type::getBool() ], false);
        self::assertSame('bool', (string) (HookRegistry::find('add_to_cart', HookKind::Filter)->types[0] ?? null));
    }

    #[Test]
    #[DataProvider('provideNames')]
    public function finds_a_similar_name(string $known, string $name, bool $is_similar): void
    {
        HookRegistry::register($known, HookKind::Action, [], false);
        HookRegistry::indexNames();

        self::assertSame($is_similar ? $known : null, HookRegistry::findSimilar($name, HookKind::Action));
        self::assertNull(HookRegistry::findSimilar($name, HookKind::Filter));
    }

    /** @return iterable<string, array{string, string, bool}> */
    public static function provideNames(): iterable
    {
        yield 'swapped letters' => ['save_post', 'save_pots', true];
        yield 'wrong letter' => ['save_post', 'save_pist', true];
        yield 'missing letter' => ['admin_notices', 'admin_notice', true];
        yield 'extra letter' => ['the_content', 'the_contents', true];
        yield 'other case' => ['init', 'Init', true];
        yield 'other separator' => ['admin_menu', 'admin-menu', true];
        yield 'no separator' => ['wp_head', 'wphead', true];
        yield 'other separator and a typo' => ['acme/order_paid', 'acme_order_piad', true];

        yield 'two typos' => ['save_post', 'svae_pots', false];
        yield 'two letters' => ['wp_footer', 'wp_foot', false];
        yield 'other prefix' => ['wp_head', 'bp_head', false];
        yield 'more words' => ['template_redirect', 'bp_template_redirect', false];
        yield 'word of three letters' => ['acme_get_order', 'acme_set_order', false];
        yield 'three letters on one side' => ['acme_post', 'acme_pos', false];
        yield 'other number' => ['acme_step1', 'acme_step2', false];
        yield 'other alphabet' => ['save', 'кошык_save', false];
        yield 'other alphabet and separator' => ['订单/支付', '订单-支付', false];
        yield 'variable part' => ['save_post_type', 'save_pots_{$type}', false];
        yield 'pattern' => ['save_post_{$type}', 'save_pots_type', false];
        yield 'no words' => ['--', '__', false];
    }

    #[Test]
    public function the_nearest_name_wins(): void
    {
        HookRegistry::register('acme/order/paid', HookKind::Action, [], false);
        HookRegistry::register('acme_order_paid', HookKind::Action, [], false);
        HookRegistry::register('delete_postmeta', HookKind::Action, [], false);
        HookRegistry::register('delete_post_meta', HookKind::Action, [], false);
        HookRegistry::indexNames();

        self::assertSame('acme_order_paid', HookRegistry::findSimilar('acme_order_paidd', HookKind::Action));
        self::assertSame('delete_post_meta', HookRegistry::findSimilar('delete-post-meta', HookKind::Action));
    }

    #[Test]
    public function suggests_only_what_was_known_before_the_analysis(): void
    {
        HookRegistry::register('acme_paid', HookKind::Action, [], false);
        HookRegistry::register('acme_closed', HookKind::Action, [], true);
        HookRegistry::register('acme_marked', null, [], true);
        HookRegistry::indexNames();
        HookRegistry::register('acme_shipped', HookKind::Action, [], false);

        self::assertSame('acme_paid', HookRegistry::findSimilar('acme_piad', HookKind::Action));
        self::assertNull(HookRegistry::findSimilar('acme_clsoed', HookKind::Action));
        self::assertNull(HookRegistry::findSimilar('acme_makred', HookKind::Action));
        self::assertNull(HookRegistry::findSimilar('acme_shippde', HookKind::Action));

        HookRegistry::reset();
        self::assertNull(HookRegistry::findSimilar('acme_piad', HookKind::Action));
    }
}
