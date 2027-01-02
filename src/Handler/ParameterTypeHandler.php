<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\Plugin\EventHandler\AfterCodebasePopulatedInterface;
use Psalm\Plugin\EventHandler\Event\AfterCodebasePopulatedEvent;
use Psalm\Type;
use Psalm\Type\Atomic\TTemplateParam;

/**
 * Adds the types that WordPress casts or parses itself to the parameters of the stubs. A stub would have to repeat the
 * rest of the docblock, such as array shapes and conditional return types, which differs between the versions of
 * wordpress-stubs.
 *
 * @internal
 */
final class ParameterTypeHandler implements AfterCodebasePopulatedInterface
{
    /** The database returns every number as a string. */
    private const NUMBER = 'numeric-string';

    /** The arguments of the old form get_terms( $taxonomy, $args ). */
    private const OLD_ARGS = 'array|string';

    /** A row of the posts table works like a WP_Post. */
    private const POST = 'numeric-string|stdClass';

    /** wp_parse_args() also takes a query string, such as 'number=5'. */
    private const QUERY_STRING = 'string';

    /** Without a site, or with 0, it is the current one. */
    private const SITE_ID = 'numeric-string|null';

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
        'get_comments' => [0 => self::QUERY_STRING],
        'get_month_link' => [0 => self::NUMBER, 1 => self::NUMBER],
        'get_pages' => [0 => self::QUERY_STRING],
        'get_post_meta' => [0 => self::NUMBER],
        'get_post_status' => [0 => self::POST],
        'get_post_type' => [0 => self::POST],
        'get_term' => [0 => self::NUMBER],
        'get_terms' => [0 => self::QUERY_STRING, 1 => self::OLD_ARGS],
        'get_the_author_meta' => [1 => self::USER_ID],
        'get_the_title' => [0 => self::POST],
        'get_user_meta' => [0 => self::USER_ID],
        'get_userdata' => [0 => self::USER_ID],
        'get_users' => [0 => self::QUERY_STRING],
        'get_year_link' => [0 => self::NUMBER],
        'human_time_diff' => [0 => self::NUMBER, 1 => self::NUMBER],
        'number_format_i18n' => [0 => self::NUMBER],
        'paginate_comments_links' => [0 => self::QUERY_STRING],
        'switch_to_blog' => [0 => self::SITE_ID],
        'translate_nooped_plural' => [1 => 'float|numeric-string'],
        'update_post_meta' => [0 => self::NUMBER],
        'update_user_meta' => [0 => self::USER_ID],
        'wp_count_terms' => [0 => self::QUERY_STRING, 1 => self::OLD_ARGS],
        'wp_delete_post' => [0 => self::NUMBER],
        'wp_get_attachment_image' => [0 => self::NUMBER],
        'wp_get_attachment_image_src' => [0 => self::NUMBER],
        'wp_get_attachment_image_url' => [0 => self::NUMBER],
        'wp_get_attachment_url' => [0 => self::NUMBER],
        'wp_list_comments' => [0 => self::QUERY_STRING],
        'wp_update_nav_menu_item' => [0 => self::NUMBER, 1 => self::NUMBER],
        // the array shape of the stubs hides the documented object
        'wp_update_post' => [0 => 'WP_Post|stdClass'],
    ];

    #[\Override]
    public static function afterCodebasePopulated(AfterCodebasePopulatedEvent $event): void
    {
        $functions = $event->getCodebase()->functions->getAllStubbedFunctions();

        foreach (self::ADDED_TYPES as $name => $types) {
            $function = $functions[$name] ?? null;
            if ($function === null) {
                continue;
            }

            foreach ($types as $position => $type) {
                $param = $function->params[$position] ?? null;
                // without a type it takes everything, and a native type decides itself what it takes
                if ($param === null || $param->type === null || $param->signature_type !== null) {
                    continue;
                }

                // A conditional return type reads the argument as a template of the parameter, so the types go to its
                // bound. Beside the template they would break the condition.
                $atomics = $param->type->getAtomicTypes();
                $template = count($atomics) === 1 ? reset($atomics) : null;
                $old = $template instanceof TTemplateParam ? $template->as : $param->type;

                // Type::combineUnionTypes() could simplify the types that are there.
                // Psalm reports a mismatch with a type that is not from a docblock as another issue.
                $new = $old->setTypes([
                    ...$old->getAtomicTypes(),
                    ...Type::parseString($type)->setFromDocblock()->getAtomicTypes(),
                ]);

                if ($template instanceof TTemplateParam && $function->template_types !== null) {
                    $function->template_types[$template->param_name][$template->defining_class] = $new;
                    $new = $param->type->setTypes([$template->replaceAs($new)]);
                }

                $param->type = $new;
            }
        }
    }
}
