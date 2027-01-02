# Taint analysis

Psalm follows user input through your code and reports the places where it is dangerous, for example as XSS or SQL injection. This [taint analysis](https://psalm.dev/docs/security_analysis/) is on by default. To turn it off, pass `--no-taint-analysis` or set `runTaintAnalysis="false"` in `psalm.xml`.

## Example

```php
// TaintedHtml, TaintedTextWithQuotes
add_shortcode( 'shop_button', 'shop_button_shortcode' );

function shop_button_shortcode( $atts ) {
    $atts = shortcode_atts( [ 'label' => 'Buy' ], $atts, 'shop_button' );

    return '<button>' . $atts['label'] . '</button>'; // not escaped
}
```

The author of a post chooses the value, as in `[shop_button label="..."]`, and WordPress prints what the callback returns. To fix it, return `'<button>' . esc_html( $atts['label'] ) . '</button>'`.

Psalm reports the callback in `add_shortcode()`, not the `return`, so a `@psalm-suppress` belongs above `add_shortcode()`. `@psalm-suppress TaintedInput` silences all `Tainted*` issues at once.

## User input

* `$_GET`, `$_POST`, `$_REQUEST`, `$_COOKIE`, and what the client sends in `$_FILES` and `$_SERVER`, such as `name` and `HTTP_HOST`
* the `$atts` and `$content` parameters of a shortcode callback (printing `$content` is accepted)
* the methods `get_param()`, `get_params()`, `get_query_params()`, `get_body_params()`, `get_json_params()`, `get_url_params()` and `get_header()` of `WP_REST_Request`. Declare the type of the parameter in the callback, as in `function shop_search( WP_REST_Request $request )` or `@param WP_REST_Request $request`. Without it, Psalm doesn't report this input.

## Dangerous places

* the return value of a shortcode callback
* the query of `$wpdb->query()`, `get_results()`, `get_row()`, `get_var()` and `get_col()`
* the first argument of `wp_remote_get()`, `wp_remote_post()`, `wp_remote_head()`, `wp_remote_request()`, `wp_redirect()`, `maybe_unserialize()`, `wp_delete_file()` and `load_template()`, [if it is user input as a whole](#urls-files-and-serialized-data)
* PHP itself: `echo`, `include`, `header()`, `file_get_contents()`, `unserialize()` and [more](https://psalm.dev/docs/security_analysis/)

## What makes a value safe

| Function | Prevents |
| --- | --- |
| `esc_html()`, `esc_attr()`, `esc_textarea()`, `esc_js()`, `wp_kses()`, `wp_kses_post()` | `TaintedHtml`, `TaintedTextWithQuotes` |
| `esc_url()` | the same, `TaintedUrlScheme`, `TaintedHtmlAttribute`, `TaintedHeader` |
| `sanitize_text_field()` | `TaintedHtml`, `TaintedHeader` |
| `shortcode_atts()` | `TaintedExtract` |
| `$wpdb->prepare()` | `TaintedSql` of the values. User input in the query string itself is still reported. |
| `esc_sql()` | `TaintedSql` |

`sanitize_text_field()` keeps quotes, so a value in HTML still needs `esc_html()` or `esc_attr()`. `wp_unslash()` and `$wpdb->esc_like()` make nothing safe.

For your own functions, see [Psalm's documentation](https://psalm.dev/docs/security_analysis/#your-own-escaping-functions).

## URLs, files and serialized data

```php
wp_redirect( wp_unslash( $_GET['to'] ) ); // TaintedRedirect
wp_remote_get( $_POST['url'] ); // TaintedSSRF
```

Use `wp_safe_redirect()` and `wp_safe_remote_get()`, which check the URL. For a file of the uploads directory, use `wp_delete_file_from_directory()`. Store data of the user as JSON instead of serializing it.

Psalm reports these functions only for `$_GET`, `$_POST`, `$_REQUEST` and `$_COOKIE`, and only when the value is the whole argument. It doesn't report

* a part of the argument, as in `wp_remote_get( $api . '/orders/' . $_GET['id'] )`, which is usually safe
* a value that comes from a parameter or a property of your code
* a value that the same function passes to any other call first, because that may be a check, as in `if ( in_array( $url, $urls, true ) )`. Calls that only clean the value, such as `sanitize_text_field()` and `wp_unslash()`, don't count.
* a value that is read with a variable or a number as the key, such as `$_GET[ $key ]`
* anything in a file that sets `reject_unsafe_urls`

PHP functions have none of these limits: `file_get_contents( $api . $_GET['path'] )` is reported.

## False reports of helper functions

Psalm may mix the calls of a function of your code: what one call gets seems to come out of another one. This happens when the function calls something that may store the value, and Psalm assumes that of most WordPress functions. It also happens with every method that a child class could override, whatever it calls; `final` or `private` avoids it for a method that calls nothing that may store the value.

`@psalm-taint-specialize` in the docblock of your function keeps its calls apart:

```php
/**
 * @param string $text
 * @return string
 * @psalm-taint-specialize
 */
function shop_clean( $text ) {
	return sanitize_text_field( wp_unslash( $text ) );
}

$search = shop_clean( (string) $_GET['search'] );

include shop_clean( 'templates/list.php' ); // TaintedInclude without the annotation
```

Psalm still reports `include shop_clean( (string) $_GET['template'] )`.

Don't use it when one call stores the value and another one returns it, for example with `update_option()` and `get_option()`. Psalm would then miss real issues.

## Limits

Psalm doesn't report these dangerous cases:

* `esc_sql()` without quotes around the value, and `$wpdb->prepare()` with a placeholder such as `%1$s` without quotes
* the result of `wp_kses()`, `wp_kses_post()` or `$content` in a quoted HTML attribute such as `title="..."`
* user input that goes into or through most other WordPress functions, such as `esc_url_raw()` or `apply_filters()`: `echo add_query_arg( 'a', $_GET['x'] )` and `echo apply_filters( 'x', $_GET['y'] )` are not reported, `echo wp_unslash( $_GET['x'] )` and `echo trim( $_GET['y'] )` are
* most WordPress functions that read or write files, such as `unzip_file()`, `wp_mkdir_p()` and the methods of `$wp_filesystem`
* `$request['id']`, `get_body()`, `get_file_params()` and `get_headers()` of a REST request
* values from the database, such as `get_option()`, and `get_query_var()`
* queries on a `$wpdb` without a type, such as an untyped parameter
* shortcode callbacks written as `[ static::class, 'render' ]` or `'self::render'`
