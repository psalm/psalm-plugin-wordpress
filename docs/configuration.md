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
| `useDefaultStubs` | `true` | `false` removes the types of WordPress, WP-CLI and the packages below, the types of globals, and the WordPress part of the [taint analysis](taint-analysis.md). Load your own [stubs](https://psalm.dev/docs/running_psalm/configuration/#stubs) instead. While it is `true`, they can add functions, but not change those of WordPress. |
| `useDefaultHooks` | `true` | `false` removes the hooks of WordPress. |
| `requireAllParams` | `false` | `true` reports `TooFewArguments` if `do_action()` or `apply_filters()` passes fewer arguments than the hook has. |
| `reportAllUnknownHooks` | `false` | `true` reports every [unknown hook](hooks.md#unknown-hooks), not only likely typos. |
| `hooks` | none | Hooks of other plugins, see [Hooks](hooks.md#add-the-hooks-of-another-plugin). |

## WordPress version

Composer installs the types of the newest WordPress 7. To check your code against an older version, such as 6.9, install its types:

```shell
composer require --dev php-stubs/wordpress-stubs:~6.9.1
```

This doesn't change the list of hooks. Versions before 6.9 aren't supported.

## WooCommerce and Advanced Custom Fields

Install the types in the version you use. The plugin loads them by itself:

```shell
composer require --dev php-stubs/woocommerce-stubs php-stubs/acf-pro-stubs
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
composer require --dev -W php-stubs/wordpress-tests-stubs:^7.2 yoast/phpunit-polyfills
```

You don't need them if the `autoloader` of your `psalm.xml` loads the test library.
