<p align="center">
  <a href="https://psalm.dev"><img src="https://raw.githubusercontent.com/psalm/psalm.dev/master/assets/images/logo.svg" alt="Psalm" height="64" align="middle"></a>
  &nbsp;&nbsp;&nbsp;
  <a href="https://wordpress.org"><picture><source media="(prefers-color-scheme: dark)" srcset="https://s.w.org/style/images/about/WordPress-logotype-wmark-white.png"><img src="https://s.w.org/style/images/about/WordPress-logotype-wmark.png" alt="WordPress" height="96" align="middle"></picture></a>
</p>

<h1 align="center">WordPress plugin for Psalm</h1>

<p align="center">
  <a href="https://packagist.org/packages/psalm/plugin-wordpress"><img src="https://img.shields.io/packagist/v/psalm/plugin-wordpress.svg" alt="Packagist version"></a>
  <a href="https://packagist.org/packages/psalm/plugin-wordpress"><img src="https://img.shields.io/packagist/dt/psalm/plugin-wordpress.svg" alt="Packagist downloads"></a>
</p>

[Psalm](https://psalm.dev/) finds bugs and vulnerabilities in PHP code without running it. This plugin adds the types of WordPress and WP-CLI, checks WordPress hooks, and tells Psalm where user input is dangerous. It supports WordPress 6.9 and 7.

```php
// HookNotFound: Hook "save_posts" not found. Did you mean "save_post"?
add_action( 'save_posts', 'wp_cache_flush' );

function acme_find_posts( WP_REST_Request $request ): array {
	global $wpdb;
	$author = $request->get_param( 'author' );

	// TaintedSql: Detected tainted SQL (CWE-89)
	return $wpdb->get_results( "SELECT * FROM $wpdb->posts WHERE post_author = $author" );
}
```

## Installation

```shell
composer require --dev -W psalm/plugin-wordpress
./vendor/bin/psalm --init . 4 # only if you have no psalm.xml yet
./vendor/bin/psalm-plugin enable psalm/plugin-wordpress
./vendor/bin/psalm
```

* While 4.0 is in beta, install `psalm/plugin-wordpress:^4.0@beta`.
* If you use `humanmade/psalm-plugin-wordpress`, follow [UPGRADING.md](UPGRADING.md) instead.
* `. 4` analyzes the whole directory with [error level](https://psalm.dev/docs/running_psalm/error_levels/) 4. Level 1 is the strictest, 8 the most lenient.
* If Psalm doesn't find the functions or constants of your own code, see [Plugins without Composer autoloading](docs/configuration.md#plugins-without-composer-autoloading).

In an existing project, fix the `Tainted*` issues first, they can be vulnerabilities. Then run `./vendor/bin/psalm --set-baseline` to accept the rest, and Psalm reports only new issues.

A minimal `psalm.xml`:

```xml
<?xml version="1.0"?>
<psalm errorLevel="4" xmlns="https://getpsalm.org/schema/config">
	<projectFiles>
		<directory name="." />
		<ignoreFiles>
			<directory name="vendor" />
		</ignoreFiles>
	</projectFiles>
	<plugins>
		<pluginClass class="Psalm\WordPressPlugin\Plugin" />
	</plugins>
</psalm>
```

## Documentation

* [Configuration](docs/configuration.md): options, WordPress versions, WooCommerce and ACF, globals, constants, tests
* [Hooks](docs/hooks.md): what is checked, and how to add your own hooks and those of other plugins
* [Taint analysis](docs/taint-analysis.md): XSS and SQL injection
* [Issues](docs/issues.md): what an issue means, how to fix or silence it

## Contributing

[tests/README.md](tests/README.md) explains the tests.

Created by @joehoyle, maintained by the Psalm community.

This project is not affiliated with or endorsed by the WordPress Foundation. WordPress is a trademark of the WordPress Foundation.
