<?php

namespace Psalm\WordPressPlugin\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psalm\Config;
use Psalm\Internal\Analyzer\ProjectAnalyzer;
use Psalm\Internal\Provider\FileProvider;
use Psalm\Internal\Provider\Providers;
use Psalm\WordPressPlugin\Hooks\DeprecatedCoreHooks;
use Psalm\WordPressPlugin\Hooks\HookRegistry;

#[CoversClass(DeprecatedCoreHooks::class)]
final class DeprecatedCoreHooksTest extends TestCase
{
    protected function setUp(): void
    {
        HookRegistry::reset();
        DeprecatedCoreHooks::reset();
        // Psalm needs it to parse a type
        $config = Config::loadFromXML(dirname(__DIR__), '<?xml version="1.0"?><psalm xmlns="https://getpsalm.org/schema/config" />');
        new ProjectAnalyzer($config, new Providers(new FileProvider()));
        DeprecatedCoreHooks::load();
    }

    protected function tearDown(): void
    {
        HookRegistry::reset();
        DeprecatedCoreHooks::reset();
    }

    #[Test]
    #[DataProvider('provideCode')]
    public function finds_out_whether_a_hook_is_used_on_purpose(string $hook_name, string $code, bool $expected): void
    {
        self::assertSame($expected, DeprecatedCoreHooks::isUsedOnPurpose($hook_name, $code));
    }

    /** @return iterable<string, array{string, string, bool}> */
    public static function provideCode(): iterable
    {
        yield 'replacement' => ['allowed_block_types', "add_filter( 'allowed_block_types_all', \$callback );", true];
        yield 'longer name than the replacement' => ['allowed_block_types', "add_filter( 'allowed_block_types_all_posts', \$callback );", false];
        yield 'name that ends with the replacement' => ['allowed_block_types', "add_filter( 'acme_allowed_block_types_all', \$callback );", false];
        yield 'replacement in a comment' => ['allowed_block_types', "<?php // TODO: add_filter( 'allowed_block_types_all', \$callback );", false];
        yield 'replacement after a comment' => ['allowed_block_types', "<?php /* 5.8 */ add_filter( 'allowed_block_types_all', \$callback );", true];

        yield 'replacement of one taxonomy' => ['edit_tag_form_fields', "add_action( 'category_edit_form_fields', \$callback );", true];
        yield 'replacement of a variable taxonomy' => ['edit_tag_form_fields', "add_action( \$taxonomy . '_edit_form_fields', \$callback );", true];
        yield 'interpolated taxonomy' => ['edit_tag_form_fields', 'add_action( "{$taxonomy}_edit_form_fields", $callback );', true];
        yield 'other hook of a taxonomy' => ['edit_tag_form_fields', "add_action( 'category_edit_form', \$callback );", false];

        yield 'function' => ['wp_get_default_privacy_policy_content', "wp_add_privacy_policy_content( 'Acme', \$text );", true];
        yield 'other function' => ['wp_get_default_privacy_policy_content', "acme_wp_add_privacy_policy_content( \$text );", false];
        yield 'method' => ['contextual_help', 'get_current_screen()->add_help_tab( $tab );', true];
        yield 'second method' => ['contextual_help', '$screen->remove_help_tab( $id );', true];
        yield 'other method' => ['contextual_help', '$screen->add_help_tabs( $tabs );', false];
        yield 'space before the arguments' => ['contextual_help', '$screen->add_help_tab ( $tab );', true];

        yield 'first of a list' => ['query_string', "add_filter( 'query_vars', \$callback );", true];
        yield 'second of a list' => ['query_string', "add_filter( 'request', \$callback );", true];
        yield 'none of a list' => ['query_string', "add_filter( 'requests', \$callback );", false];
        yield 'other new hook of the same version' => ['wpmu_new_blog', "add_action( 'wp_insert_site', \$callback );", true];
        yield 'one of two' => ['user_confirmed_action_email_content', "add_filter( 'user_erasure_fulfillment_email_content', \$callback );", true];
        yield 'neither of two' => ['user_confirmed_action_email_content', "add_filter( 'user_erasure_fulfillment_email_headers', \$callback );", false];

        yield 'version' => ['allowed_block_types', "version_compare( \$wp_version, '5.8', '<' )", true];
        yield 'version with patch' => ['allowed_block_types', 'version_compare( $wp_version, "5.8.0", "<" )', true];
        yield 'later patch' => ['allowed_block_types', "version_compare( \$wp_version, '5.8.1', '<' )", false];
        yield 'version with a suffix' => ['allowed_block_types', "version_compare( \$wp_version, '5.8-alpha', '<' )", true];
        yield 'patch with a suffix' => ['allowed_block_types', "version_compare( \$wp_version, '5.8.0-RC1', '<' )", true];
        yield 'version with two suffixes' => ['allowed_block_types', "version_compare( \$wp_version, '5.8-alpha-1', '<' )", true];
        yield 'number' => ['allowed_block_types', '$ratio = 5.8;', false];
        yield 'version of a patch' => ['retreive_password', "version_compare( \$wp_version, '1.5.1', '<' )", true];
        yield 'version without its patch' => ['retreive_password', "version_compare( \$wp_version, '1.5', '<' )", false];

        yield 'no replacement' => ['delete_blog', "add_action( 'delete_blog', \$callback );", true];
        yield 'not deprecated by WordPress' => ['init', "add_action( 'init', \$callback );", false];
    }
}
