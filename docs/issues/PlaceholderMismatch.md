# PlaceholderMismatch

The query of `$wpdb->prepare()` has more placeholders than values, so WordPress does not run it. `prepare()` returns an empty string, and `$wpdb->query()` or `$wpdb->get_results()` then send nothing to the database. WordPress mentions this only in debug mode (`WP_DEBUG`).

The same happens to a query with one placeholder that gets an array with another number of values. Here `prepare()` returns `null`.

## Example

The comment shows what Psalm prints. The value for `%d` is missing, so no product is renamed:

```php
// PlaceholderMismatch: The query has 2 placeholders, but 1 value is passed, so
// WordPress does not run it
$wpdb->query( $wpdb->prepare( 'UPDATE shop_products SET name = %s WHERE id = %d', 'Green tea' ) );
```

Pass one value for each placeholder:

```php
$wpdb->query( $wpdb->prepare( 'UPDATE shop_products SET name = %s WHERE id = %d', 'Green tea', 12 ) );
```

A percent sign also starts a placeholder. Here `%f` of `%foo%` is one, so the query has two placeholders and only one value:

```php
// PlaceholderMismatch: The query has at least 2 placeholders, but 1 value is passed,
// so WordPress does not run it
echo (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_title LIKE '%foo%' AND post_author = %d", 5 ) );
```

Write each literal percent sign twice:

```php
echo (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_title LIKE '%%foo%%' AND post_author = %d", 5 ) );
```

A query without any value does not need `prepare()`.

## Silence the issue

Put `/** @psalm-suppress PlaceholderMismatch */` above the statement with `prepare()`. The query still does not run. There are [more ways to silence an issue](index.md#silence-an-issue), for example for a whole directory.

## Limits

Psalm reports only a call that certainly does not run the query. It says "at least" if it does not know a part of the query, such as `$wpdb->posts` or the result of a function. It reports nothing:

* if there are more values than placeholders, except an array for a query with one placeholder,
* if it does not know the number of values, such as with `...$ids`, an array in a variable or a value of type `mixed`. A single value is also unknown if it is a property or the result of a function, or if only a docblock names its type,
* if an unknown part of the query is next to a `%`, such as `'%{$name}%'`,
* if a variable holds a query with unknown parts, such as `$sql = "SELECT * FROM $table"`.
