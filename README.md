<p align="center">
  <a href="https://psalm.dev"><img src="https://raw.githubusercontent.com/psalm/psalm.dev/master/assets/images/logo.svg" alt="Psalm" height="64" align="middle"></a>
  &nbsp;&nbsp;&nbsp;
  <a href="https://wordpress.org"><picture><source media="(prefers-color-scheme: dark)" srcset="https://s.w.org/style/images/about/WordPress-logotype-wmark-white.png"><img src="https://s.w.org/style/images/about/WordPress-logotype-wmark.png" alt="WordPress" height="96" align="middle"></picture></a>
</p>

<h1 align="center">WordPress plugin for Psalm</h1>

<p align="center">
  <a href="https://packagist.org/packages/psalm/plugin-wordpress"><img src="https://img.shields.io/packagist/v/psalm/plugin-wordpress.svg" alt="Packagist version"></a>
  <a href="https://shepherd.dev/github/psalm/psalm-plugin-wordpress"><img src="https://shepherd.dev/github/psalm/psalm-plugin-wordpress/coverage.svg" alt="Type coverage"></a>
  <a href="https://github.com/psalm/psalm-plugin-wordpress/actions/workflows/ci.yml?query=branch%3Amaster"><img src="https://github.com/psalm/psalm-plugin-wordpress/actions/workflows/ci.yml/badge.svg?branch=master" alt="CI"></a>
</p>

[Psalm](https://psalm.dev/) finds bugs and vulnerabilities in PHP code without running it. This plugin teaches Psalm the types and hooks of WordPress, and where user input is dangerous. You see mistakes like these before the code runs on a site. The comment above each call is what Psalm reports:

```php
// HookNotFound: Hook "save_posts" not found. Did you mean "save_post"?
add_action( 'save_posts', 'wp_cache_flush' ); // WordPress never calls this

// TaintedHtml: Detected tainted HTML (CWE-79)
add_shortcode( 'shop_button', function ( $atts ) {
    $atts = shortcode_atts( [ 'label' => 'Buy' ], $atts );
    return '<button>' . $atts['label'] . '</button>'; // XSS: needs esc_html()
} );

// MissingPermissionCallback: The REST endpoint has no "permission_callback",
// so WordPress does not check who calls it.
register_rest_route( 'shop/v1', '/cache', [
    'methods'  => 'DELETE',
    'callback' => 'wp_cache_flush', // any visitor can flush the cache
] );
```

`label` is user input: the author of a post writes it, as in `[shop_button label="..."]`.

## Installation

Psalm 7 needs PHP 8.2 or newer to run, but no WordPress installation. Your plugin or theme can still support [older versions of PHP and WordPress](docs/configuration.md#php-version).

Give Psalm its own directory, so that its dependencies can't conflict with yours, such as PHPUnit 9. With PHPUnit 11 or newer, or without PHPUnit, it can also be one of [your development dependencies](docs/configuration.md#psalm-with-your-other-development-dependencies).

Run this in the directory of your plugin or theme:

```shell
mkdir -p tools/psalm
composer require --working-dir=tools/psalm "psalm/plugin-wordpress:^4.0@beta"
```

Version 4.0 is in beta. Without `:^4.0@beta`, Composer installs the stable [3.4](https://github.com/psalm/psalm-plugin-wordpress/tree/3.4.2), which this README doesn't describe.

<!-- @todo-by https://github.com/vimeo/psalm/pull/18449 replace this psalm.xml with "psalm --init", once a plugin can add these settings there -->
Save this as `psalm.xml`. [`errorLevel`](https://psalm.dev/docs/running_psalm/error_levels/) 1 is the strictest, 8 the most lenient:

```xml
<?xml version="1.0"?>
<psalm
    errorLevel="4"
    allFunctionsGlobal="true"
    allConstantsGlobal="true"
    findUnusedCode="false"
    ensureOverrideAttribute="false"
    strictBinaryOperands="false"
    xmlns="https://getpsalm.org/schema/config"
>
    <projectFiles>
        <directory name="." />
        <ignoreFiles allowMissingFiles="true">
            <directory name="node_modules" />
            <directory name="tests" />
            <directory name="**/vendor" />
            <directory name="**/vendor*prefixed" />
        </ignoreFiles>
    </projectFiles>
    <extraFiles allowMissingFiles="true">
        <directory name="**/vendor" />
        <directory name="**/vendor*prefixed" />
        <ignoreFiles allowMissingFiles="true">
            <directory name="node_modules" />
            <directory name="tests" />
            <directory name="tools/psalm" />
            <directory name="vendor" />
        </ignoreFiles>
    </extraFiles>
    <plugins>
        <pluginClass class="Psalm\WordPressPlugin\Plugin" />
    </plugins>
</psalm>
```

WordPress code often loads its files with `require`, so `allFunctionsGlobal` and `allConstantsGlobal` make your functions and constants known in every file. The options set to `false` turn off checks that report a lot of correct WordPress code: unused code (WordPress often calls it by name), methods without `#[\Override]`, and calculations that mix types such as `int` and `float`; `findUnusedCode` is worth turning on later, as it also finds unused variables. Tests need [more setup](docs/configuration.md#tests), so ignore your other test directories too.

Psalm doesn't report issues in bundled libraries, such as in `includes/lib/vendor` or `vendor-prefixed`, and `<extraFiles>` makes their classes and functions known. If yours are in other directories, or if `vendor` isn't from Composer, see [Bundled libraries](docs/configuration.md#bundled-libraries).

Run Psalm. If your plugin has a `composer.json`, run `composer install` first:

```shell
./tools/psalm/vendor/bin/psalm
```

* Add `tools/psalm/vendor` to `.gitignore` and commit the other new files.
* To upgrade from `humanmade/psalm-plugin-wordpress`, follow [UPGRADING.md](UPGRADING.md) instead.

## Existing code

Expect hundreds of issues in the first run on an old plugin. You can also [start with fewer](docs/configuration.md#fewer-issues), for example if you already use PHPStan. Fix the `Tainted*` issues first: they can be vulnerabilities, and the baseline would hide them. To list them, run `./tools/psalm/vendor/bin/psalm | grep Tainted`. Then accept the rest as the baseline:

```shell
./tools/psalm/vendor/bin/psalm --set-baseline
```

Commit `psalm-baseline.xml` and the changed `psalm.xml`. From now on, Psalm reports only new issues. After you fix an old one, run `./tools/psalm/vendor/bin/psalm --update-baseline`. Until then, Psalm reports `UnusedBaselineEntry` and fails with exit code 2, also in CI.

## Continuous integration

For GitHub Actions, save this as `.github/workflows/psalm.yml` and replace `main` with your default branch. If Psalm finds errors, the job fails and the diff of the pull request shows them. For GitHub code scanning, GitLab and other systems, see [docs/ci.md](docs/ci.md).

```yaml
name: Psalm
on:
  push:
    branches: [main]
  pull_request:
permissions:
  contents: read
jobs:
  psalm:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v7
      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.4'
          coverage: none
      - run: composer install --no-interaction
        if: hashFiles('composer.json') != ''
      - run: composer install --no-interaction --working-dir=tools/psalm
      - run: ./tools/psalm/vendor/bin/psalm --output-format=github
```

## PHPStan and PHP_CodeSniffer

You can run Psalm next to both. Neither reports the three problems above (checked with PHPStan 2 on level 9, phpstan-wordpress 2.0 and WordPress Coding Standards 3.4).

* PHPStan with [phpstan-wordpress](https://github.com/szepeviktor/phpstan-wordpress) also checks types and hook callbacks. Psalm adds taint analysis, which [PHPStan doesn't have](https://github.com/phpstan/phpstan/issues/8038), and reports typos in hook names and missing permission callbacks.
* The [WordPress Coding Standards](https://github.com/WordPress/WordPress-Coding-Standards) check whether a value is escaped where it is printed. Psalm follows the value through your functions. It doesn't follow values that are read from the database, such as with `get_option()`, or passed through most WordPress functions, such as `apply_filters()` ([all limits](docs/taint-analysis.md#limits)). It doesn't check nonces or code style either, so keep using the standards.

## Documentation

* [Configuration](docs/configuration.md): options, versions, WooCommerce and ACF, globals, constants, tests
* [Hooks](docs/hooks.md): what is checked, and how to add your own hooks and those of other plugins
* [Taint analysis](docs/taint-analysis.md): XSS and SQL injection
* [Issues](docs/issues/index.md): what an issue means, how to fix or silence it

To contribute, start with [tests/README.md](tests/README.md). Created by Joe Hoyle, maintained in the [Psalm organisation](https://github.com/psalm).

This project is not affiliated with or endorsed by the WordPress Foundation. WordPress is a trademark of the WordPress Foundation.
