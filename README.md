# WordPress plugin for Psalm

[![Packagist](https://img.shields.io/packagist/v/humanmade/psalm-plugin-wordpress.svg)](https://packagist.org/packages/humanmade/psalm-plugin-wordpress)
[![Packagist](https://img.shields.io/packagist/dt/humanmade/psalm-plugin-wordpress.svg)](https://packagist.org/packages/humanmade/psalm-plugin-wordpress)

Write type-safe WordPress code.
This plugin supports WordPress 6 and 7 (currently up to WP 7.2) and generally also works on WordPress trunk and beta/RC versions.
To analyze against an older WordPress version, require its stubs, for example `composer require --dev php-stubs/wordpress-stubs:~6.9.0`.

This [Psalm](https://psalm.dev/) plugin provides all WordPress and WP CLI stubs, so your WordPress based project or plugin will have type information for calls to WordPress APIs. This ensures your WordPress plugin or theme has less bugs!

- [x] Stubs for all of WordPress Core
- [x] Stubs for WP CLI
- [x] Types for common WordPress globals such as `$wpdb` and `$wp_query`
- [x] Types for `apply_filters` return values.
- [x] Types for `add_filter` / `add_action`, where a callback without parameters is accepted if `accepted_args` is not passed
- [x] Types for `wp_list_pluck` return values.
- [x] Configuration options to use your own stubs

## Installation

Please refer to the [full Psalm documentation](https://psalm.dev/quickstart) for a more detailed guide on introducing Psalm into your project.

Install the package (it installs Psalm too), enable the plugin and run Psalm:

```shell
composer require --dev humanmade/psalm-plugin-wordpress
./vendor/bin/psalm --init # only if you have no psalm.xml yet
./vendor/bin/psalm-plugin enable humanmade/psalm-plugin-wordpress
./vendor/bin/psalm
```

## Configuration

If you follow the installation instructions, the `psalm-plugin` command will add this plugin configuration to the `psalm.xml` configuration file.

```xml
<?xml version="1.0"?>
<psalm xmlns="https://getpsalm.org/schema/config">
	<!-- project configuration -->

	<plugins>
		<pluginClass class="PsalmWordPress\Plugin" />
	</plugins>
</psalm>
```

Further details about plugins can be found on [Psalm's website](https://psalm.dev/docs/running_psalm/plugins/using_plugins/).

### Default WordPress stubs

If you do not want to use the default WordPress class/method/function stubs, which are part of this plugin, `useDefaultStubs` must be set to `false`:

```xml
<pluginClass class="PsalmWordPress\Plugin">
	<useDefaultStubs value="false" />
</pluginClass>
```

### WordPress globals

Common WordPress globals are typed, so `global $wpdb;` gives you a `wpdb` instance. The typed globals are those that WordPress has set by the `init` action, so none of them is nullable.

To type a global that the plugin leaves out, or to change one of its types, declare it in `psalm.xml`:

```xml
<globals>
	<var name="post" type="WP_Post|null" />
</globals>
```

Setting `useDefaultStubs` to `false` also turns off the types of these globals.

### WordPress test library

To analyze tests that extend `WP_UnitTestCase`, install the stubs of the WordPress test library, and the plugin loads them along with the default stubs:

```shell
composer require --dev php-stubs/wordpress-tests-stubs:^7.2
```

`yoast/phpunit-polyfills`, which the test library itself needs, has to be installed with Composer too. We also recommend [psalm/plugin-phpunit](https://github.com/psalm/psalm-plugin-phpunit), which teaches Psalm how PHPUnit runs tests.

### Default WordPress hooks

If you do not want to use the default WordPress hooks, which are part of this plugin, `useDefaultHooks` must be set to `false`:

```xml
<pluginClass class="PsalmWordPress\Plugin">
	<useDefaultHooks value="false" />
</pluginClass>
```

### Custom hooks

You can also provide custom hooks:

```xml
<pluginClass class="PsalmWordPress\Plugin">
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

The plugin expects a JSON representation of the hooks as per [wp-hooks/generator](https://github.com/wp-hooks/generator).

### Require passing all parameters

If you want to get an error if `apply_filters` and `do_action` do not have the same number of parameters in all cases, `requireAllParams` must be set to `true`:

```xml
<pluginClass class="PsalmWordPress\Plugin">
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

## Interested in contributing?

Feel free to open a PR to fix bugs or add features!

In addition, have a look at Psalm's [contribution guidelines](https://github.com/vimeo/psalm/blob/master/CONTRIBUTING.md).

## Who made this

Created by @joehoyle, maintained by the Psalm community.
