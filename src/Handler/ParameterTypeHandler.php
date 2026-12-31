<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\Plugin\EventHandler\AfterClassLikeVisitInterface;
use Psalm\Plugin\EventHandler\AfterCodebasePopulatedInterface;
use Psalm\Plugin\EventHandler\Event\AfterClassLikeVisitEvent;
use Psalm\Plugin\EventHandler\Event\AfterCodebasePopulatedEvent;
use Psalm\Storage\FunctionLikeStorage;
use Psalm\Type;
use Psalm\Type\Atomic\TKeyedArray;
use Psalm\Type\Union;

/**
 * Adds the types that WordPress casts itself, and the array keys that it reads, to the parameters of the stubs. A stub
 * would have to repeat the rest of the docblock, such as array shapes and conditional return types, which differs between
 * the versions of wordpress-stubs. Methods get theirs before Psalm copies the types into the subclasses.
 *
 * @internal
 */
final class ParameterTypeHandler implements AfterClassLikeVisitInterface, AfterCodebasePopulatedInterface
{
    /** The database returns every number as a string. */
    private const NUMBER = 'numeric-string';

    /** A row of the posts table works like a WP_Post. */
    private const POST = 'numeric-string|stdClass';

    /** Without a site, or with 0, it is the current one. */
    private const SITE_ID = 'numeric-string|null';

    /** Code passes the filter https_local_ssl_verify here, which is documented as bool|string. */
    private const SSL_VERIFY = 'array{sslverify?: bool|string}';

    /** WP_Post::$post_author can be empty, which is the same as 0. */
    private const USER_ID = "numeric-string|''";

    /** The types to add, by function and position of the parameter. */
    private const ADDED_TYPES = [
        '_n' => [2 => 'float|numeric-string'],
        '_nx' => [2 => 'float|numeric-string'],
        'add_post_meta' => [0 => self::NUMBER],
        'count_user_posts' => [0 => self::USER_ID],
        'date_i18n' => [1 => self::NUMBER],
        'get_author_posts_url' => [0 => self::USER_ID],
        'get_avatar' => [1 => self::NUMBER],
        'get_blog_option' => [0 => self::SITE_ID],
        'get_comment_link' => [0 => self::NUMBER],
        'get_month_link' => [0 => self::NUMBER, 1 => self::NUMBER],
        'get_post_meta' => [0 => self::NUMBER],
        'get_post_status' => [0 => self::POST],
        'get_post_type' => [0 => self::POST],
        'get_term' => [0 => self::NUMBER],
        'get_the_author_meta' => [1 => self::USER_ID],
        'get_the_title' => [0 => self::POST],
        'get_user_meta' => [0 => self::USER_ID],
        'get_userdata' => [0 => self::USER_ID],
        'get_year_link' => [0 => self::NUMBER],
        'human_time_diff' => [0 => self::NUMBER, 1 => self::NUMBER],
        'number_format_i18n' => [0 => self::NUMBER],
        'register_post_type' => [1 => 'array{menu_position?: int|null}'],
        'switch_to_blog' => [0 => self::SITE_ID],
        'translate_nooped_plural' => [1 => 'float|numeric-string'],
        'update_post_meta' => [0 => self::NUMBER],
        'update_user_meta' => [0 => self::USER_ID],
        'wp_delete_post' => [0 => self::NUMBER],
        'wp_editor' => [2 => 'array{editor_height?: int|numeric-string}'],
        'wp_get_attachment_image' => [0 => self::NUMBER],
        'wp_get_attachment_image_src' => [0 => self::NUMBER],
        'wp_get_attachment_image_url' => [0 => self::NUMBER],
        'wp_get_attachment_url' => [0 => self::NUMBER],
        'wp_remote_get' => [1 => self::SSL_VERIFY],
        'wp_remote_post' => [1 => self::SSL_VERIFY],
        'wp_update_nav_menu_item' => [0 => self::NUMBER, 1 => self::NUMBER],
        // the array shape of the stubs hides the documented object
        'wp_update_post' => [0 => 'WP_Post|stdClass'],
    ];

    /** The types to add to methods, by class, method and position of the parameter. */
    private const ADDED_METHOD_TYPES = [
        'Plugin_Upgrader' => ['install' => [1 => 'array{overwrite_package?: bool}']],
        'WP_Widget' => ['__construct' => [2 => 'array{customize_selective_refresh?: bool}']],
    ];

    #[\Override]
    public static function afterClassLikeVisit(AfterClassLikeVisitEvent $event): void
    {
        $storage = $event->getStorage();
        foreach (self::ADDED_METHOD_TYPES[$storage->name] ?? [] as $method => $types) {
            if (isset($storage->methods[$method])) {
                self::addToParams($storage->methods[$method], $types);
            }
        }
    }

    #[\Override]
    public static function afterCodebasePopulated(AfterCodebasePopulatedEvent $event): void
    {
        $functions = $event->getCodebase()->functions->getAllStubbedFunctions();

        foreach (self::ADDED_TYPES as $name => $types) {
            if (isset($functions[$name])) {
                self::addToParams($functions[$name], $types);
            }
        }
    }

    /** @param array<int, string> $types by position of the parameter */
    private static function addToParams(FunctionLikeStorage $function, array $types): void
    {
        foreach ($types as $position => $type) {
            $param = $function->params[$position] ?? null;
            // without a type it takes everything, and a native type decides itself what it takes
            if ($param === null || $param->type === null || $param->signature_type !== null) {
                continue;
            }

            // Psalm reports a mismatch with a type that is not from a docblock as another issue.
            $param->type = self::addTypes($param->type, Type::parseString($type)->setFromDocblock());
        }
    }

    /** A type holds one array only, so the keys of an added array shape go into the shape that is there. */
    private static function addTypes(Union $type, Union $added): Union
    {
        $atomics = $added->getAtomicTypes();
        $keys = $atomics['array'] ?? null;
        if ($keys instanceof TKeyedArray) {
            unset($atomics['array']);
            $shape = $type->getAtomicTypes()['array'] ?? null;
            if ($shape instanceof TKeyedArray) {
                $properties = $shape->properties;
                foreach ($keys->properties as $key => $value) {
                    $properties[$key] = Type::combineUnionTypes($properties[$key] ?? null, $value);
                }

                $atomics['array'] = $shape->setProperties($properties);
            }
        }

        // Type::combineUnionTypes() could simplify the types that are there
        return $type->setTypes([...$type->getAtomicTypes(), ...$atomics]);
    }
}
