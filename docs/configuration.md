# Configuration

Options of the plugin go into its `<pluginClass>` element in `psalm.xml`:

```xml
<pluginClass class="Psalm\WordPressPlugin\Plugin">
    <requireAllParams value="true" />
    <hooks>
        <directory name="hooks/woocommerce" />
    </hooks>
</pluginClass>
```

| Option | Default | Effect |
| --- | --- | --- |
| `useDefaultStubs` | `true` | `false` removes the types of WordPress, WP-CLI and the packages below, the types of globals, and the WordPress part of the [taint analysis](taint-analysis.md). Load your own [stubs](https://psalm.dev/docs/running_psalm/configuration/#stubs) instead. With `true`, your own stubs can add functions, but can't change those of WordPress. |
| `useDefaultHooks` | `true` | `false` removes the hooks of WordPress. |
| `requireAllParams` | `false` | `true` reports `TooFewArguments` if `do_action()` or `apply_filters()` passes fewer arguments than the hook has. |
| `reportAllUnknownHooks` | `false` | `true` reports every [unknown hook](hooks.md#unknown-hooks), not only likely typos. |
| `minimumWordPressVersion` | `Requires at least` of your plugin or theme | The oldest WordPress version that you support, such as `6.3`. Psalm reports [functions and methods that are newer](issues/RequiresNewerWordPress.md). |
| `hooks` | none | Hooks of other plugins, see [Hooks](hooks.md#add-the-hooks-of-another-plugin). |

## PHP version

Psalm takes the lowest PHP version that `require.php` in your `composer.json` allows, such as 7.4 for `>=7.4`, and reports newer syntax. To set another version, or if you have no `composer.json`, use [`phpVersion`](https://psalm.dev/docs/running_psalm/configuration/#phpversion) in `psalm.xml`.

## WordPress version

Composer installs the types of the newest WordPress 7. To check your code against an older version, such as 6.9, install its types:

```shell
composer require --working-dir=tools/psalm php-stubs/wordpress-stubs:~6.9.1
```

This doesn't change the list of hooks.

6.9 is the oldest version you can choose. If your plugin supports older ones, Psalm reports [functions and methods that are newer](issues/RequiresNewerWordPress.md) than `Requires at least`, but not classes, parameters or hooks.

## Psalm with your other development dependencies

The [README](https://github.com/psalm/psalm-plugin-wordpress#installation) installs Psalm in `tools/psalm`. If your project has PHPUnit 11 or newer, or no PHPUnit, you can add it to your own `composer.json` instead:

```shell
composer require --dev psalm/plugin-wordpress
```

Write `./vendor/bin/psalm` where the documentation says `./tools/psalm/vendor/bin/psalm`, `--dev` where it says `--working-dir=tools/psalm`, and remove `composer install --no-interaction --working-dir=tools/psalm` from the CI workflow.

`composer install` then needs PHP 8.2 or newer, also in a CI job that runs your tests on an older version.

## Fewer issues

To see mainly the [issues about WordPress](issues/index.md) and the [taint analysis](taint-analysis.md), for example because PHPStan already checks your types, set `errorLevel="8"` on `<psalm>` in `psalm.xml`.

Most of the other issues that remain are about functions, classes and constants of other plugins that Psalm can't find. [Issues](issues/index.md#common-issues-of-psalm) says how to solve them.

### `false` and `null` of PHP functions

Some PHP functions return `false` or `null` when they fail, and Psalm expects your code to handle it:

```php
/** @return string */
function shop_box() {
    ob_start();
    echo 'Shop';
    return ob_get_clean(); // FalsableReturnStatement
}
```

Here it can't fail, because `ob_start()` comes first, so a cast is enough: `return (string) ob_get_clean();`. Where the function can fail, check for `false` or `null` instead.

`errorLevel="8"` already hides such issues. To hide them at a stricter level, add this to `<psalm>` in `psalm.xml`:

```xml
ignoreInternalFunctionFalseReturn="true"
ignoreInternalFunctionNullReturn="true"
```

This also hides real bugs: `file_get_contents()` returns `false` if it can't read the file, `strtotime()` if it doesn't understand the date, and `preg_replace()` with the `u` modifier returns `null` for invalid UTF-8. Psalm still reports the `false` of `strpos()`, and of WordPress functions such as `get_permalink()`.

## WooCommerce and Advanced Custom Fields

Install the types in the version you use. The plugin loads them by itself:

```shell
composer require --working-dir=tools/psalm php-stubs/woocommerce-stubs php-stubs/acf-pro-stubs
```

They contain no hooks, so [add those](hooks.md#add-the-hooks-of-another-plugin) too. Don't install the types of the plugin you are analyzing: they replace its own.

## Bundled libraries

The `psalm.xml` of [`psalm --init .`](https://github.com/psalm/psalm-plugin-wordpress#installation) doesn't check directories named `vendor`, `vendor-prefixed` or `vendor_prefixed`. If your plugin has libraries somewhere else, add their directory in two places, for example `<directory name="includes/libraries" />`:

* in the `<ignoreFiles>` of `<projectFiles>`, so that Psalm doesn't report issues in the libraries
* directly in `<extraFiles>`, not in its `<ignoreFiles>`, so that Psalm still knows their classes and functions

Psalm reads the `vendor` directory in the root of your project through Composer's autoloader. If you filled it without Composer, remove `<directory name="vendor" />` from the `<ignoreFiles>` of `<extraFiles>`.

Psalm can miss user input that goes through bundled libraries, and [doesn't find their hooks](hooks.md#where-hooks-come-from).

## Globals

`$wpdb`, `$wp_filter`, `$wp_version` and `$table_prefix` have a type. Checks such as `isset( $wpdb )` are fine: Psalm reports them as errors only at error levels 1 and 2, for example as `RedundantConditionGivenDocblockType`. Declare other globals inside the `<psalm>` element:

```xml
<globals>
    <var name="post" type="WP_Post|null" />
    <var name="wp_query" type="WP_Query" />
</globals>
```

This also types the variable in template files. Psalm takes a type that you declare here as sure, so add `|null` if the variable can be unset.

## Constants from `wp-config.php`

Constants that are defined outside of the analyzed code need a file that defines them, such as `tests/psalm-bootstrap.php`:

```php
<?php

define( 'WP_HOME', 'https://example.org' );
```

Then add `autoloader="tests/psalm-bootstrap.php"` to the `<psalm>` element of `psalm.xml`.

Constants of WordPress such as `ABSPATH`, `WP_CONTENT_DIR` and `WP_DEBUG` are already known.

## Tests

To analyze your tests, remove their directories from the `<ignoreFiles>` of `<projectFiles>` in `psalm.xml`. For `WP_UnitTestCase`, install its types, unless the `autoloader` of your `psalm.xml` loads the test library:

```shell
composer require --working-dir=tools/psalm -W php-stubs/wordpress-tests-stubs:^7.2 yoast/phpunit-polyfills
```

If Psalm crashes on tests for PHPUnit 11 or older, or reports correct tags such as `@dataProvider`, update `psalm/plugin-phpunit` to 1.7.1 or newer: `composer update --working-dir=tools/psalm -W`.
