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
| `useDefaultStubs` | `true` | `false` removes the types of WordPress, WP-CLI and the packages below, the types of globals, the WordPress part of the [taint analysis](taint-analysis.md), and the issues [`MissingCapabilityCheck`](issues/MissingCapabilityCheck.md), [`MissingNonceCheck`](issues/MissingNonceCheck.md) and [`PrivateWordPressFunction`](issues/PrivateWordPressFunction.md). Load your own [stubs](https://psalm.dev/docs/running_psalm/configuration/#stubs) instead. With `true`, your own stubs can add functions, but can't change those of WordPress. |
| `useDefaultHooks` | `true` | `false` removes the hooks of WordPress. |
| `requireAllParams` | `false` | `true` reports `TooFewArguments` if `do_action()` or `apply_filters()` passes fewer arguments than the hook has. |
| `reportAllUnknownHooks` | `false` | `true` reports every [unknown hook](hooks.md#unknown-hooks), not only likely typos. |
| `hooks` | none | Hooks of other plugins, see [Hooks](hooks.md#add-the-hooks-of-another-plugin). |

## PHP version

Psalm takes the lowest PHP version that `require.php` in your `composer.json` allows, such as 7.4 for `>=7.4`, and reports newer syntax. To set another version, or if you have no `composer.json`, use [`phpVersion`](https://psalm.dev/docs/running_psalm/configuration/#phpversion) in `psalm.xml`.

## WordPress version

Composer installs the types of the newest WordPress 7. To check your code against an older version, such as 6.9, install its types:

```shell
composer require --working-dir=tools/psalm php-stubs/wordpress-stubs:~6.9.1
```

This doesn't change the list of hooks.

6.9 is the oldest version you can choose. You can still analyze a plugin that supports older ones, but Psalm then doesn't notice calls of functions that are missing in those versions.

## Psalm with your other development dependencies

The [README](https://github.com/psalm/psalm-plugin-wordpress#installation) installs Psalm in `tools/psalm`. If your project has PHPUnit 11 or newer, or no PHPUnit, you can add it to your own `composer.json` instead:

```shell
composer require --dev "psalm/plugin-wordpress:^4.0@beta"
```

The `psalm.xml` stays the same. Write `./vendor/bin/psalm` where the documentation says `./tools/psalm/vendor/bin/psalm`, `--dev` where it says `--working-dir=tools/psalm`, and remove `composer install --no-interaction --working-dir=tools/psalm` from the CI workflow.

`composer install` then needs PHP 8.2 or newer, also in a CI job that runs your tests on an older version.

## Fewer issues

To see mainly the [issues about WordPress](issues/index.md) and the [taint analysis](taint-analysis.md), for example because PHPStan already checks your types, set two attributes of `<psalm>` in `psalm.xml`:

```xml
<psalm errorLevel="8" findUnusedCode="false" xmlns="https://getpsalm.org/schema/config">
```

Most of the other issues that remain are about functions, classes and constants that Psalm can't find, and `MissingOverrideAttribute`. [Issues](issues/index.md#common-issues-of-psalm) says how to solve them.

## WooCommerce and Advanced Custom Fields

Install the types in the version you use. The plugin loads them by itself:

```shell
composer require --working-dir=tools/psalm php-stubs/woocommerce-stubs php-stubs/acf-pro-stubs
```

They contain no hooks, so [add those](hooks.md#add-the-hooks-of-another-plugin) too. Don't install the types of the plugin you are analyzing: they replace its own.

## Globals

`$wpdb`, `$wp_filter`, `$wp_version` and `$table_prefix` have a type. Declare other globals inside the `<psalm>` element:

```xml
<globals>
    <var name="post" type="WP_Post|null" />
    <var name="wp_query" type="WP_Query" />
</globals>
```

This also types the variable in template files.

## Plugins without Composer autoloading

If your code loads its files with `require`, Psalm may report `UndefinedFunction` or `UndefinedConstant` for your own functions and constants. Make them known in every file:

```xml
<psalm allFunctionsGlobal="true" allConstantsGlobal="true" xmlns="https://getpsalm.org/schema/config">
```

## Constants from `wp-config.php`

Constants that are defined outside of the analyzed code need a file that defines them, such as `tests/psalm-bootstrap.php`:

```php
<?php

define( 'WP_HOME', 'https://example.org' );
```

```xml
<psalm autoloader="tests/psalm-bootstrap.php" xmlns="https://getpsalm.org/schema/config">
```

Constants of WordPress such as `ABSPATH`, `WP_CONTENT_DIR` and `WP_DEBUG` are already known.

## WordPress test library

To analyze tests that extend `WP_UnitTestCase`, install its types:

```shell
composer require --working-dir=tools/psalm -W php-stubs/wordpress-tests-stubs:^7.2 yoast/phpunit-polyfills
```

You don't need them if the `autoloader` of your `psalm.xml` loads the test library.
