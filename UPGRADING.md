# Upgrading

## From 3.x to 4.0

### 1. Replace the package

The package is now `psalm/plugin-wordpress`. Remove the old one first, because Composer doesn't install both:

```shell
composer remove --dev humanmade/psalm-plugin-wordpress
composer require --dev psalm/plugin-wordpress:^4.0
```

While 4.0 is in beta, end the second command with `psalm/plugin-wordpress:^4.0@beta`.

If another package requires version 3 under the old name, Composer refuses the new one until that package allows version 4.

These minimum versions have changed. They matter if your `composer.json` lists one of these packages itself:

| Package | 3.4 | 4.0 |
| --- | --- | --- |
| `vimeo/psalm` | 7.48 | 7.54 |
| `php-stubs/wordpress-stubs` | 6.0 | 6.9.1 |
| `php-stubs/wp-cli-stubs` | 2.7 | 2.11 |
| `wp-hooks/wordpress-core` | 1.3 | 1.11 |

Composer now installs the WordPress 7 stubs. If your project runs on WordPress 6.9, pin its stubs:

```shell
composer require --dev php-stubs/wordpress-stubs:~6.9.1
```

To analyze against a WordPress version before 6.9, stay on 3.4.

### 2. Check `psalm.xml`

The new name changes nothing here, the plugin class is still `PsalmWordPress\Plugin`. Two mistakes that had no clear message before now stop the run:

* `useDefaultStubs`, `useDefaultHooks`, `requireAllParams` and `recursive` take only `true` or `false`, in lower case and as an attribute. Write `<requireAllParams value="true" />`, not `<requireAllParams>true</requireAllParams>`.
* A file in `<hooks>` must be a valid hook file. Generate a broken one again with [wp-hooks/generator](https://github.com/wp-hooks/generator) or remove it.

If `<stubs>` lists the files of `php-stubs/woocommerce-stubs`, `php-stubs/acf-pro-stubs` or `php-stubs/wordpress-tests-stubs`, you can remove them. The plugin loads them when they are installed.

### 3. Look at the new issues

Many false positives are gone, but Psalm also knows more about your code now, so expect new issues:

* **`$wpdb`** has a type after `global $wpdb`. Psalm checks the calls on it and reports, for example, an `UndefinedMethod`, where it only had `MixedMethodCall` before.
* **Constants** such as `HOUR_IN_SECONDS` and `ARRAY_A` were `mixed`. Now Psalm reports a wrong use of them, for example as `InvalidScalarArgument`.
* **Hooks** are found in every file of the project. This removes `HookNotFound` for them, and Psalm checks the callbacks of these hooks against their documented parameters.
* **Taint analysis** follows user input from shortcode attributes, REST requests and `wp_unslash()` to HTML, SQL and other dangerous places. The issues are `TaintedHtml`, `TaintedTextWithQuotes`, `TaintedSql` and similar. For a shortcode, Psalm reports them at the `add_shortcode()` call. The [README](README.md#taint-analysis) explains what each escaping function protects against.
* **`Mixed*` issues** can appear on error level 1 where the plugin guessed a type before, such as the values of `wp_parse_args( $args, $defaults )` when `$args` is a plain `array`.
* **The WordPress 7 stubs** have more exact types than the ones of WordPress 6.

Read the `Tainted*` issues first, they can be real vulnerabilities. To leave them for later, run Psalm with `--no-taint-analysis`.

### 4. Update the baseline

If you use a baseline, remove the entries of the issues that are gone:

```shell
./vendor/bin/psalm --update-baseline
```

Then run Psalm and fix what is new. To accept the rest, write the baseline again:

```shell
./vendor/bin/psalm --set-baseline=psalm-baseline.xml
```

`HookNotFound`, `HookInvalidArgs` and `DeprecatedHook` keep their names, so your suppressions of them still work.

### What is public

Only the class name `PsalmWordPress\Plugin`, its options in `psalm.xml` and the names of its issues are public, everything else is internal and may change in any release.
