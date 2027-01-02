# Hooks

## What is checked

```php
// InvalidArgument: Argument 2 of add_action expects callable[impure](int),
// but callable[impure](int, WP_Post):void provided
add_action( 'save_post', 'shop_update_index' ); // WordPress passes only 1 argument

// No issue
add_action( 'save_post', 'shop_update_index', 10, 2 );

function shop_update_index( int $post_id, WP_Post $post ): void {}
```

* The name of the hook is no [typo](#unknown-hooks), and `did_action()` and `did_filter()` use a hook of their kind. If not, Psalm reports [`HookNotFound`](issues/HookNotFound.md). `add_action()`, `has_filter()` and similar functions work with both kinds, as in WordPress.
* The callback accepts the arguments of the hook. A function or method of your own may ignore any of them, also if `accepted_args` counts them. `accepted_args` may be higher than their number. `do_action()` without arguments passes an empty string, so the callback may require one parameter. Psalm doesn't check its type.
* The callback of a filter returns the type of the filtered value. It may also return `false` for a few filters of WordPress that take it to turn something off, such as `redirect_canonical` or `big_image_size_threshold`.
* `do_action()` and `apply_filters()` pass the documented types.

`apply_filters()` returns the documented type. Another plugin can return anything, so a check such as `is_array()` on the value is fine: Psalm reports it as an error only at error levels 1 and 2, for example as `RedundantConditionGivenDocblockType`.

## Unknown hooks

Most unknown hooks belong to a plugin that isn't installed, so Psalm reports a name only if it looks like a typo of a known hook, such as `save_pots` or `save-post` for `save_post`. To report every unknown hook, set [`reportAllUnknownHooks`](configuration.md) to `true`.

## Where hooks come from

* WordPress
* the code in `<projectFiles>`: calls such as `do_action()`, `apply_filters()` and `wp_schedule_event()`
* the [hook files](#add-the-hooks-of-another-plugin) in `psalm.xml`

This includes the hooks that WordPress deprecated, such as `allowed_block_types`: Psalm reports [`DeprecatedHook`](issues/DeprecatedHook.md) if WordPress names a replacement.

Hooks of code in `<ignoreFiles>` (such as `vendor`) or `<extraFiles>` aren't found, so [add them](#add-the-hooks-of-another-plugin).

## Document your own hook

Describe the arguments with `@param`. The first one of a filter is the filtered value:

```php
function shop_price_label( float $price, int $product_id ): string {
    /**
     * Filters the label of a price.
     *
     * @param string $label      The label.
     * @param int    $product_id The product.
     */
    $label = apply_filters( 'shop_price_label', number_format( $price, 2 ), $product_id );

    return $label;
}

// InvalidArgument: Argument 2 of add_filter expects callable[impure](string):string,
// but Closure[pure](string):void provided
add_filter( 'shop_price_label', function ( string $label ): void {} ); // returns nothing
```

The docblock must be right above the call, or above `return`, `echo` or `$variable =` with the call. It isn't read above a cast such as `return (string) apply_filters( ... )`, above `$this->label =` or `if`, or if the call is an argument of another function. Assign the value to a variable there.

Without a docblock the arguments are `mixed`, so Psalm checks only their number.

## Add the hooks of another plugin

Generate hook files from the code of the plugin with [wp-hooks/generator](https://github.com/wp-hooks/generator). It needs PHP 8.3 and can't be installed next to Psalm, so give it its own directory:

```shell
composer create-project wp-hooks/generator ~/wp-hooks-generator
mkdir -p hooks/acme-shop
project=$PWD
cd ~/wp-hooks-generator
./bin/wp-hooks-generator --input=/path/to/acme-shop --output="$project/hooks/acme-shop"
```

If it stops at a docblock it can't read, leave out that file with `--ignore-files=path/in/the/plugin.php`.

Then add the directory to `psalm.xml`:

```xml
<pluginClass class="Psalm\WordPressPlugin\Plugin">
    <hooks>
        <directory name="hooks/acme-shop" />
    </hooks>
</pluginClass>
```

Psalm reads `actions.json`, `filters.json` and `hooks.json` in a directory. `recursive="true"` also includes all directories below. Paths are relative to `psalm.xml`.

The generator leaves out hooks without a docblock, and Psalm can't match names like `'order_status_' . $status` in the generated files. Write these by hand into `hooks/acme-shop/hooks.json`, with `{$name}` for the variable part:

```json
{
    "hooks": [
        {
            "name": "acme_shop_order_{$status}",
            "type": "action",
            "args": 2,
            "doc": {
                "tags": [
                    { "name": "param", "types": [ "int" ] },
                    { "name": "param", "types": [ "string" ] }
                ]
            }
        }
    ]
}
```

## Dynamic hook names

A hook fired as `do_action( "shop_order_{$status}" )` or `do_action( 'shop_order_' . $status )` is found as `shop_order_paid`. Psalm doesn't check a call if it can't tell the name, such as `add_action( $hooks[ $key ], $callback )`.

Several hooks can have the same dynamic name. WordPress passes a post to `rest_insert_{$post_type}` and a term to `rest_insert_{$taxonomy}`, so Psalm doesn't check the callback of `rest_insert_genre`.

A call such as `do_action( $hook )` doesn't show the name of the hook, so it declares nothing: no types for the callbacks, and a notice such as `_deprecated_hook( $hook, '2.0' )` deprecates nothing. Any string in that file can be the name, except one that is itself the name in `add_action()` or a similar call. Psalm doesn't report a hook with such a name as unknown.
