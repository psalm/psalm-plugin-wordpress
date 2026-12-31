# Upgrading

## From 3.x to 4.0

### 1. Replace the package

The package is now `psalm/plugin-wordpress`. Remove the old one first, because Composer doesn't install both:

```shell
composer remove --dev humanmade/psalm-plugin-wordpress
composer require --dev -W "psalm/plugin-wordpress:^4.0@beta"
```

4.0 is in beta, so the command needs `@beta`. `-W` lets Composer update Psalm too, if your `composer.json` lists it.

If another package requires version 3 under the old name, Composer refuses the new one until that package allows version 4.

These minimum versions have changed. If your `composer.json` lists one of these packages with an older version, raise it first:

| Package | 3.4 | 4.0 |
| --- | --- | --- |
| `vimeo/psalm` | 7.48 | 7.61 |
| `php-stubs/wordpress-stubs` | 6.0 | 6.9.1 |
| `php-stubs/wp-cli-stubs` | 2.7 | 2.11 |
| `wp-hooks/wordpress-core` | 1.3 | 1.11 |
| `psalm/psalm-plugin-api` | 0.5.8 | 0.5.11 |

Composer now prefers the WordPress 7 stubs. If your project runs on WordPress 6.9, pin its stubs:

```shell
composer require --dev php-stubs/wordpress-stubs:~6.9.1
```

To analyze against a WordPress version before 6.9, stay on 3.4.

### 2. Check `psalm.xml`

The namespace is now `Psalm\WordPressPlugin`, so change the class of the plugin:

```xml
<pluginClass class="Psalm\WordPressPlugin\Plugin" />
```

The old name `PsalmWordPress\Plugin` still works here, so this step can wait. Don't run `psalm-plugin enable` instead: it doesn't know the old class name and adds a second entry.

PHP code that uses another class of the old namespace has to change.

Two mistakes that had no clear message before now stop the run:

* `useDefaultStubs`, `useDefaultHooks`, `requireAllParams` and `recursive` take only `true` or `false`, in lower case and as an attribute. Write `<requireAllParams value="true" />`, not `<requireAllParams>true</requireAllParams>`.
* A file in `<hooks>` must be a valid hook file. Generate a broken one again with [wp-hooks/generator](https://github.com/wp-hooks/generator) or remove it. This includes every `actions.json`, `filters.json` and `hooks.json` in a directory with `recursive="true"`, which is now searched at any depth.

The plugin now loads `php-stubs/woocommerce-stubs`, `php-stubs/acf-pro-stubs` and `php-stubs/wordpress-tests-stubs` when they are installed. You can remove their files from `<stubs>`, unless `useDefaultStubs` is `false`.

If Psalm reports your own functions or constants as undefined, add `allFunctionsGlobal="true"` and `allConstantsGlobal="true"` to `<psalm>`. The [README](README.md#installation) shows more attributes that reduce noise.

### 3. Look at the new issues

Many false positives are gone, but Psalm also knows more about your code now, so expect new issues:

* **`$wpdb`** has a type after `global $wpdb`. Psalm checks the calls on it and reports, for example, an `UndefinedMethod`, where it only had `MixedMethodCall` before. The rows of `get_results()` are `stdClass` objects by default and no longer `ArrayObject`, so `$row['post_title']` is an error unless you pass `ARRAY_A`.
* **Constants** such as `HOUR_IN_SECONDS` and `ARRAY_A` were `mixed`. Now Psalm reports a wrong use of them, for example as `InvalidScalarArgument`.
* **Hooks** are found in every file of the project. This removes `HookNotFound` for them, and Psalm checks the callbacks of these hooks against their documented parameters. `add_action()` on a filter and `add_filter()` on an action are no longer reported, and neither is an `accepted_args` higher than the number of arguments. A callback on a filter has to return the value, also with `add_action()`.
* **REST routes** without a `permission_callback` are reported as [`MissingPermissionCallback`](docs/issues/MissingPermissionCallback.md).
* **Private functions of WordPress**, such as `_get_cron_array()`, are reported as [`PrivateWordPressFunction`](docs/issues/PrivateWordPressFunction.md). This is an error only at error level 1.
* **Old forms of arguments**, such as `get_terms( 'category', $args )` and `get_users( 'role=editor' )`, are reported as [`LegacyArguments`](docs/issues/LegacyArguments.md) at error levels 1 to 4.
* **Deprecated hooks of WordPress**, such as `allowed_block_types`, are reported as [`DeprecatedHook`](docs/issues/DeprecatedHook.md) with their replacement.
* **Taint analysis** follows shortcode attributes and REST requests to HTML, SQL and other dangerous places, also through functions such as `wp_unslash()` and `sanitize_text_field()`. The issues are `TaintedHtml`, `TaintedTextWithQuotes`, `TaintedSql` and similar. If the callback of a shortcode returns an attribute without escaping it, Psalm reports it at the `add_shortcode()` call. [Taint analysis](docs/taint-analysis.md) explains what each escaping function protects against.
* **Unknown hooks** are reported only if the name looks like a typo of a known one, because most of them belong to other plugins. To get `HookNotFound` again for every unknown hook whose name is written in the call or in a constant, set [`reportAllUnknownHooks`](docs/hooks.md#unknown-hooks) to `true`.
* **`wp_list_pluck()`** keeps the keys of the array by default, as WordPress does. If you need a `list`, call `array_values()` on the result.
* **`Mixed*` issues** can appear on error level 1 where the plugin guessed a type before, such as the values of `wp_parse_args( $args, $defaults )` when `$args` is a plain `array`.
* **The WordPress 7 stubs** have more exact types than the ones of WordPress 6.
* **`UndefinedGlobalVariable` and `InvalidGlobal`** are no longer reported. WordPress includes template files from a function, so their variables and `global $post;` are fine. An undefined variable in a function is still reported. To get the two issues again, add this to `psalm.xml`:

    ```xml
    <issueHandlers>
        <UndefinedGlobalVariable errorLevel="error" />
        <InvalidGlobal errorLevel="error" />
    </issueHandlers>
    ```

    If `psalm.xml` has an `<InvalidGlobal>` entry for one directory, remove it. Psalm keeps such an entry and then reports the issue everywhere else.

Read the `Tainted*` issues first, they can be real vulnerabilities. To leave them for later, run Psalm with `--no-taint-analysis`.

### 4. Update the baseline

If you use a baseline, remove the entries of the issues that are gone:

```shell
./vendor/bin/psalm --update-baseline
```

Then run Psalm and fix what is new. To accept the rest, write the baseline again:

```shell
./vendor/bin/psalm --set-baseline
```

`HookNotFound`, `HookInvalidArgs` and `DeprecatedHook` keep their names, so your suppressions of them still work. If `findUnusedPsalmSuppress` is on, Psalm reports the suppressions that are no longer needed as `UnusedPsalmSuppress`. Delete them.

### What is public

Only the plugin class `Psalm\WordPressPlugin\Plugin`, its options in `psalm.xml` and the names of its issues are public, everything else is internal and may change in any release.
