# Issues

These issues come from this plugin. Psalm reports them at every error level, except [`HookNameCollision`](HookNameCollision.md#error-or-info), [`LegacyArguments`](LegacyArguments.md#error-or-info) and [`PrivateWordPressFunction`](PrivateWordPressFunction.md#error-or-info).

| Issue | What is wrong |
| --- | --- |
| [`DeprecatedHook`](DeprecatedHook.md) | The hook is deprecated, a later version can remove it. |
| [`HookInvalidArgs`](HookInvalidArgs.md) | WordPress passes an argument to a PHP function that takes none. |
| [`HookNameCollision`](HookNameCollision.md) | An action and a filter have the same name. |
| [`HookNotFound`](HookNotFound.md) | The name of the hook has a typo, or `did_action()` or `did_filter()` uses a hook of the other kind. |
| [`LegacyArguments`](LegacyArguments.md) | A string instead of an array of arguments, or `get_terms()` with the taxonomy first. |
| [`MissingPermissionCallback`](MissingPermissionCallback.md) | Everybody can call the REST route. |
| [`PlaceholderMismatch`](PlaceholderMismatch.md) | The number of values does not fit the placeholders of `$wpdb->prepare()`, so WordPress does not run the query. |
| [`PrivateWordPressFunction`](PrivateWordPressFunction.md) | Only WordPress itself should call the function. |
| [`RequiresNewerWordPress`](RequiresNewerWordPress.md) | The function or method is newer than the oldest WordPress version that you support. |

All others are [issues of Psalm itself](#common-issues-of-psalm).

## Silence an issue

One call:

```php
/** @psalm-suppress PrivateWordPressFunction */
echo count( _get_cron_array() );
```

A directory or the whole project, in `psalm.xml`. Only the issues of this plugin need `<PluginIssue>`:

```xml
<issueHandlers>
    <PluginIssue name="HookNotFound">
        <errorLevel type="suppress">
            <directory name="integrations" />
        </errorLevel>
    </PluginIssue>
    <MissingOverrideAttribute errorLevel="suppress" />
</issueHandlers>
```

All existing issues: use a [baseline](https://psalm.dev/docs/running_psalm/dealing_with_code_issues/#using-a-baseline-file). If Psalm reports `UnusedBaselineEntry` after you fixed an issue, run `./tools/psalm/vendor/bin/psalm --update-baseline`.

The baseline also hides `Tainted*` issues. To see those you haven't fixed yet, delete their elements, such as `<TaintedHtml>`, from `psalm-baseline.xml`. Psalm then reports them again and exits with code 2, so CI fails until you fix them.

## Common issues of Psalm

| Issue | Meaning and fix |
| --- | --- |
| [`InvalidArgument`](https://psalm.dev/docs/running_psalm/issues/InvalidArgument/), [`InvalidScalarArgument`](https://psalm.dev/docs/running_psalm/issues/InvalidScalarArgument/) at `add_action()` or `add_filter()` | The callback doesn't fit the [hook](../hooks.md#what-is-checked). Correct its types, or pass the number of its parameters as 4th argument. |
| [`TaintedHtml`](https://psalm.dev/docs/running_psalm/issues/TaintedHtml/), [`TaintedTextWithQuotes`](https://psalm.dev/docs/running_psalm/issues/TaintedTextWithQuotes/) | User input is printed. [Escape it](../taint-analysis.md#what-makes-a-value-safe). |
| [`TaintedSql`](https://psalm.dev/docs/running_psalm/issues/TaintedSql/) | User input is in a query. Pass it as a value to `$wpdb->prepare()`. |
| [`UndefinedFunction`](https://psalm.dev/docs/running_psalm/issues/UndefinedFunction/), [`UndefinedConstant`](https://psalm.dev/docs/running_psalm/issues/UndefinedConstant/) | For your own code, set `allFunctionsGlobal` and `allConstantsGlobal`, as [`psalm --init`](https://github.com/psalm/psalm-plugin-wordpress#installation) does. See also [constants from `wp-config.php`](../configuration.md#constants-from-wp-configphp) and [WooCommerce and ACF](../configuration.md#woocommerce-and-advanced-custom-fields). |
| [`UndefinedClass`](https://psalm.dev/docs/running_psalm/issues/UndefinedClass/) | For a class of another plugin, install its [types](../configuration.md#woocommerce-and-advanced-custom-fields) or add its code to [`<extraFiles>`](https://psalm.dev/docs/running_psalm/configuration/#extrafiles). |
| [`UndefinedPropertyFetch`](https://psalm.dev/docs/running_psalm/issues/UndefinedPropertyFetch/) of `WP_Error` | A function such as `get_term()` can return an error. Check `$term instanceof WP_Term` first. |
| [`UnresolvableInclude`](https://psalm.dev/docs/running_psalm/issues/UnresolvableInclude/) | The path has a variable or the result of a function. A literal path after a constant, such as `MY_PLUGIN_DIR . 'inc/admin.php'`, is not reported. Psalm follows the file only with `__DIR__ . '/inc/admin.php'`. |
| [`MissingOverrideAttribute`](https://psalm.dev/docs/running_psalm/issues/MissingOverrideAttribute/) | Add `#[\Override]` to the method, or set `ensureOverrideAttribute="false"` in `psalm.xml`. |
| [`PossiblyUnusedMethod`](https://psalm.dev/docs/running_psalm/issues/PossiblyUnusedMethod/), [`UnusedClass`](https://psalm.dev/docs/running_psalm/issues/UnusedClass/) | WordPress uses some code by name, such as `column_title()` of a list table. Add `@psalm-api` to the docblock of the class. |
| [`UnusedParam`](https://psalm.dev/docs/running_psalm/issues/UnusedParam/), [`PossiblyUnusedParam`](https://psalm.dev/docs/running_psalm/issues/PossiblyUnusedParam/) | A hook callback needs only a later argument. Start the name of the unused parameter with `_`, such as `$_post_id`. |
