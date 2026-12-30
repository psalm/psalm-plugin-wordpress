# WordPress plugin for Psalm

[![Packagist](https://img.shields.io/packagist/v/psalm/plugin-wordpress.svg)](https://packagist.org/packages/psalm/plugin-wordpress)
[![Packagist](https://img.shields.io/packagist/dt/psalm/plugin-wordpress.svg)](https://packagist.org/packages/psalm/plugin-wordpress)

Write type-safe WordPress code.
This plugin supports WordPress 6.9 and 7 (currently up to WP 7.2) and generally also works on WordPress trunk and beta/RC versions.
To analyze against an older WordPress version, require its stubs, for example `composer require --dev php-stubs/wordpress-stubs:~6.9.1`.

This [Psalm](https://psalm.dev/) plugin provides all WordPress and WP CLI stubs, so your WordPress based project or plugin will have type information for calls to WordPress APIs. This ensures your WordPress plugin or theme has less bugs!

- [x] Stubs for all of WordPress Core
- [x] Stubs for WP CLI
- [x] Types for common WordPress globals such as `$wpdb`
- [x] Types for `apply_filters` return values.
- [x] Types for `add_filter` / `add_action`, where a callback without parameters is accepted if `accepted_args` is not passed
- [x] Types for `wp_list_pluck` return values.
- [x] Detection of typos in hook names, such as `save_pots` for `save_post`
- [x] Reports REST routes without a `permission_callback`
- [x] Taint analysis for shortcodes, escaping functions, REST requests and `$wpdb`
- [x] Configuration options to use your own stubs

## Installation

Please refer to the [full Psalm documentation](https://psalm.dev/quickstart) for a more detailed guide on introducing Psalm into your project.

Install the package (it installs Psalm too), enable the plugin and run Psalm:

```shell
composer require --dev -W psalm/plugin-wordpress
./vendor/bin/psalm --init . 4 # only if you have no psalm.xml yet
./vendor/bin/psalm-plugin enable psalm/plugin-wordpress
./vendor/bin/psalm
```

Composer doesn't pick a beta version by itself. While 4.0 is in beta, install `psalm/plugin-wordpress:^4.0@beta`.

If you use `humanmade/psalm-plugin-wordpress`, the former name of this package, follow [UPGRADING.md](UPGRADING.md).

The arguments of `--init` are the directory to analyze and the [error level](https://psalm.dev/docs/running_psalm/error_levels/). Without them Psalm chooses both itself: it may analyze only `src` and skip the main plugin file, or choose a level that hides errors.

## Configuration

If you follow the installation instructions, the `psalm-plugin` command will add this plugin configuration to the `psalm.xml` configuration file. The options below take `true` or `false`, and any other value stops the run.

```xml
<?xml version="1.0"?>
<psalm xmlns="https://getpsalm.org/schema/config">
	<!-- project configuration -->

	<plugins>
		<pluginClass class="Psalm\WordPressPlugin\Plugin" />
	</plugins>
</psalm>
```

Before 4.0 the class was `PsalmWordPress\Plugin`. That name still works in `psalm.xml`. Rename it there before you use `psalm-plugin` again, as the command does not know that both names are the same plugin.

Further details about plugins can be found on [Psalm's website](https://psalm.dev/docs/running_psalm/plugins/using_plugins/).

### Default WordPress stubs

If you do not want to use the default WordPress class/method/function stubs, which are part of this plugin, `useDefaultStubs` must be set to `false`:

```xml
<pluginClass class="Psalm\WordPressPlugin\Plugin">
	<useDefaultStubs value="false" />
</pluginClass>
```

### WordPress globals

`global $wpdb;` gives you a `wpdb` instance. `$wp_filter`, `$wp_version` and `$table_prefix` have types too. The plugin leaves out globals such as `$wp_query`, because WordPress sets them after the first hooks have run.

To type a global that the plugin leaves out, or to change one of its types, declare it in `psalm.xml`:

```xml
<globals>
	<var name="post" type="WP_Post|null" />
	<var name="wp_query" type="WP_Query" />
</globals>
```

Setting `useDefaultStubs` to `false` also turns off the types of these globals.

### WordPress test library

To analyze tests that extend `WP_UnitTestCase`, install the stubs of the WordPress test library, and the plugin loads them along with the default stubs:

```shell
composer require --dev php-stubs/wordpress-tests-stubs:^7.2 yoast/phpunit-polyfills
```

The stubs replace the declarations of your own test bootstrap. If the `autoloader` in `psalm.xml` already loads the test library, you don't need them. We also recommend [psalm/plugin-phpunit](https://github.com/psalm/psalm-plugin-phpunit), which teaches Psalm how PHPUnit runs tests.

### WooCommerce and Advanced Custom Fields

The plugin loads the stubs of WooCommerce and Advanced Custom Fields along with the default stubs once they are installed. If you listed these files in `<stubs>`, you can remove them from there.

For WooCommerce, run `composer require --dev php-stubs/woocommerce-stubs` and pick the version of your WooCommerce. The stubs are 5 MB, which adds about 2 seconds and 200 MB of memory to each run.

For Advanced Custom Fields, run `composer require --dev php-stubs/acf-pro-stubs` and pick the version of your ACF.

Don't install the stubs of the plugin you are analyzing, such as WooCommerce or ACF itself. They replace the declarations of its code.

### Default WordPress hooks

If you do not want to use the default WordPress hooks, which are part of this plugin, `useDefaultHooks` must be set to `false`:

```xml
<pluginClass class="Psalm\WordPressPlugin\Plugin">
	<useDefaultHooks value="false" />
</pluginClass>
```

### Custom hooks

You can also provide custom hooks:

```xml
<pluginClass class="Psalm\WordPressPlugin\Plugin">
	<hooks>
		<directory name="some/dir/hooks" recursive="true" />
		<directory name="/absolute/other/dir/hooks" />
		<file name="my-special-hooks/actions.json" />
	</hooks>
</pluginClass>
```

If a directory is provided, the plugin will search for the following files:

* `actions.json`
* `filters.json`
* `hooks.json`

With `recursive="true"` it also searches all directories below.

The plugin expects a JSON representation of the hooks as per [wp-hooks/generator](https://github.com/wp-hooks/generator). A broken file stops the run, and so does a listed file or directory that does not exist.

### Unknown hooks

The plugin does not know the hooks of other plugins, so an unknown hook is usually correct code. `HookNotFound` is reported only if the name looks like a typo of a known hook of the same kind:

* the same words with another case or other separators, such as `admin-menu` for `admin_menu`
* one word of four letters or more with one letter wrong, missing or extra, or with two neighbouring letters swapped, such as `save_pots` for `save_post`

The known hooks are the ones of WordPress, of your [custom hooks](#custom-hooks) and of your project. An action used as a filter, or a filter used as an action, is reported too.

If you want to get an error for every unknown hook whose name is written in the call or in a constant, `reportAllUnknownHooks` must be set to `true`:

```xml
<pluginClass class="Psalm\WordPressPlugin\Plugin">
	<reportAllUnknownHooks value="true" />
</pluginClass>
```

### Require passing all parameters

If you want to get an error if `apply_filters` and `do_action` do not have the same number of parameters in all cases, `requireAllParams` must be set to `true`:

```xml
<pluginClass class="Psalm\WordPressPlugin\Plugin">
	<requireAllParams value="true" />
</pluginClass>
```

### WordPress paths

To help Psalm analyze your project you might need to define some of WordPress' default global constants such as those for paths.

```xml
<?xml version="1.0"?>
<psalm autoloader="tests/bootstrap.php" xmlns="https://getpsalm.org/schema/config">
	<!-- project configuration -->
</psalm>
```

The following example bootstrap file is for a Bedrock installation:

```php
<?php

require_once dirname( __DIR__ ) . '/config/application.php';

define( 'WPMU_PLUGIN_DIR', WP_CONTENT_DIR . '/mu-plugins' );

define( 'WP_PLUGIN_DIR', WP_CONTENT_DIR . '/plugins' );
```

You could require WordPress' default constants functions but that requires a lot more boilerplating to allow those functions to effectively define constants.

### Legacy plugins

Some plugins load their files with `require` or `include` and not with Composer, so Psalm may then report `UndefinedFunction` or `UndefinedConstant`. These options make functions and constants declared in any scanned file known everywhere:

```xml
<psalm allFunctionsGlobal="true" allConstantsGlobal="true" xmlns="https://getpsalm.org/schema/config">
	<!-- project configuration -->
</psalm>
```

## REST routes

`MissingPermissionCallback` reports an endpoint of `register_rest_route()` without a `permission_callback`. WordPress requires it. Without it, WordPress does not check who calls the endpoint, and only the debug mode shows a notice. Pass a callback that checks the permission, or `'__return_true'` if the endpoint is public on purpose. Psalm checks only options written as an array in the call.

## Taint analysis

Psalm's [taint analysis](https://psalm.dev/docs/security_analysis/) follows user input to the places where it's dangerous, for example to find XSS and SQL injection. It runs by default, unless `runTaintAnalysis` is `false` in `psalm.xml` or you pass `--no-taint-analysis`. This plugin tells it about shortcodes, REST requests, `$wpdb` and the WordPress escaping functions.

For `add_shortcode( $tag, $callback )`:

* The `$atts` parameter of the callback is user input.
* The `$content` parameter is user input too, but printing it as HTML is accepted.
* WordPress prints what the callback returns, so HTML and quotes must not reach it.
* `shortcode_atts()` keeps the taint of its arguments, also in `extract( shortcode_atts( ... ) )`.

For REST requests and `$wpdb`:

* These `WP_REST_Request` methods return user input: `get_param()`, `get_params()`, `get_query_params()`, `get_body_params()`, `get_json_params()`, `get_url_params()` and `get_header()`.
* The query string of `$wpdb->query()`, `get_results()`, `get_row()`, `get_var()` and `get_col()` must not contain user input.
* `$wpdb->prepare()` protects the values you pass for the placeholders. It doesn't protect the query string.
* `wp_unslash()` and `$wpdb->esc_like()` keep the taint of their argument.

The escaping functions remove these kinds of taint. The rest stays: `esc_url()` doesn't protect against SSRF, and `sanitize_text_field()` keeps quotes.

| Function | Removes |
| --- | --- |
| `esc_html()`, `esc_attr()`, `esc_textarea()`, `esc_js()` | `html`, `has_quotes` |
| `esc_url()` | `html`, `has_quotes`, `html_attribute`, `url_scheme`, `header` |
| `wp_kses()`, `wp_kses_post()` | `html`, `has_quotes` |
| `sanitize_text_field()` | `html`, `header` |
| `shortcode_atts()` | `extract` |
| `esc_sql()` | `sql`, which is only safe inside quotes |

All of this needs the [default stubs](#default-wordpress-stubs): `useDefaultStubs` set to `false` turns the taint support of this plugin off.

### Example

```php
add_shortcode( 'currency', 'currency_shortcode' );

function currency_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'append' => '*' ), $atts, 'currency' );

	// TaintedHtml: the author of a post chooses the value, as in [currency append="..."]
	return '<span>' . $atts['append'] . '</span>';
}
```

Returning `'<span>' . esc_html( $atts['append'] ) . '</span>'` fixes it.

Psalm reports this at the callback argument of `add_shortcode()`, not at the `return`, so a `@psalm-suppress` belongs on the `add_shortcode()` call.

```php
function get_posts_of( WP_REST_Request $request, wpdb $wpdb ): void {
	$author = (string) $request->get_param( 'author' );

	// TaintedSql: a visitor can send ?author=0 OR 1=1
	$wpdb->get_results( "SELECT * FROM $wpdb->posts WHERE post_author = " . $author );
}
```

Passing `$wpdb->prepare( "SELECT * FROM $wpdb->posts WHERE post_author = %d", $author )` as the query fixes it.

### Limits

* `wp_kses()` and `wp_kses_post()` in an HTML attribute aren't reported, although the markup they allow can break out of it.
* Printing `$content` isn't reported, because WordPress filters the content of authors who may not write any HTML. This includes printing it in an HTML attribute, which isn't safe.
* Callbacks Psalm can't resolve aren't analysed, including `array( static::class, 'method' )` and `'self::method'`.
* The variables of `extract( $atts )` aren't tainted if `$atts` holds the result of `shortcode_atts()` with a shortcode name, because a filter can change its keys. `EXTR_PREFIX_ALL` and similar flags aren't supported either.
* A query unpacked together with its values, as in `$wpdb->prepare( ...$args )`, isn't checked.
* `esc_sql()` without quotes around the value isn't reported, although it doesn't protect there.
* `$wpdb->prepare()` adds no quotes around numbered or formatted string placeholders such as `%1$s` and `%5s`, so put quotes around them in the query. Psalm doesn't report it if you don't.
* `$request['id']`, `get_body()`, `get_file_params()` and `get_headers()` aren't treated as user input.

## Interested in contributing?

Feel free to open a PR to fix bugs or add features! [tests/README.md](tests/README.md) explains how to test them.

Title it as a [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/) header, for example `fix(hooks): accept callbacks without parameters`, because the release notes are built from PR titles. `feat` raises the minor version, `!` after the type marks a breaking change and raises the major version, and every other type raises the patch version.

In addition, have a look at Psalm's [contribution guidelines](https://github.com/vimeo/psalm/blob/master/CONTRIBUTING.md).

## Who made this

Created by @joehoyle, maintained by the Psalm community.
