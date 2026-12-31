# LegacyArguments

The call uses an old form of the arguments: a string instead of an array, or the taxonomy as the first argument of `get_terms()` or `wp_count_terms()`. WordPress still accepts it, but Psalm can't check the names and types of such arguments, so a typo stays unnoticed.

## Example

The comments show what Psalm prints:

```php
// LegacyArguments: Pass the taxonomy of get_terms() in the array of arguments:
// get_terms( [ 'taxonomy' => ... ] )
wp_cache_set( 'shop_categories', get_terms( 'category', [ 'hide_empty' => false ] ) );

// LegacyArguments: Pass the arguments of get_comments() as an array, not as a string
echo count( get_comments( 'post_id=1&number=5' ) );
```

Pass one array:

```php
wp_cache_set( 'shop_categories', get_terms( [ 'taxonomy' => 'category', 'hide_empty' => false ] ) );

echo count( get_comments( [ 'post_id' => 1, 'number' => 5 ] ) );
```

Psalm then also knows the result for `fields` and `count`, such as a list of IDs for `'fields' => 'ids'`.

The new form needs WordPress 4.5 for `get_terms()`, and 5.6 for `wp_count_terms()`.

## Which functions are checked

`get_comments()`, `get_pages()`, `get_terms()`, `get_users()`, `paginate_comments_links()`, `wp_count_terms()` and `wp_list_comments()`. Other functions are checked as before: most report a string as `InvalidArgument`.

## Error or info

This is an error at [error levels](https://psalm.dev/docs/running_psalm/error_levels/) 1 to 4. At 5 to 8 it is an info, which Psalm shows only with `--show-info=true`. There are [several ways to silence an issue](index.md#silence-an-issue).
