# Issues

These issues come from this plugin. Psalm reports them at every error level, except [`PrivateWordPressFunction`](PrivateWordPressFunction.md#error-or-info).

| Issue | What is wrong |
| --- | --- |
| [`DeprecatedHook`](DeprecatedHook.md) | The hook is deprecated, a later version can remove it. |
| [`HookInvalidArgs`](HookInvalidArgs.md) | WordPress passes an argument to a PHP function that takes none. |
| [`HookNotFound`](HookNotFound.md) | The name of the hook has a typo, or an action is used as a filter or the other way around. |
| [`MissingCapabilityCheck`](MissingCapabilityCheck.md) | The callback changes data, but doesn't check what the user may do. |
| [`MissingNonceCheck`](MissingNonceCheck.md) | Another site can make a logged-in user change data. |
| [`MissingPermissionCallback`](MissingPermissionCallback.md) | Everybody can call the REST route. |
| [`PrivateWordPressFunction`](PrivateWordPressFunction.md) | Only WordPress itself should call the function. |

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
    <InvalidGlobal errorLevel="suppress" />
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
| [`UndefinedFunction`](https://psalm.dev/docs/running_psalm/issues/UndefinedFunction/), [`UndefinedConstant`](https://psalm.dev/docs/running_psalm/issues/UndefinedConstant/) | For your own code, set [`allFunctionsGlobal` and `allConstantsGlobal`](../configuration.md#plugins-without-composer-autoloading). See also [constants from `wp-config.php`](../configuration.md#constants-from-wp-configphp) and [WooCommerce and ACF](../configuration.md#woocommerce-and-advanced-custom-fields). |
| [`UndefinedClass`](https://psalm.dev/docs/running_psalm/issues/UndefinedClass/) | For a class of another plugin, install its [types](../configuration.md#woocommerce-and-advanced-custom-fields) or add its code to [`<extraFiles>`](https://psalm.dev/docs/running_psalm/configuration/#extrafiles). |
| [`UndefinedGlobalVariable`](https://psalm.dev/docs/running_psalm/issues/UndefinedGlobalVariable/) in a template | Declare the variable with `/** @var string $title */` at the top of the file, or as a [global](../configuration.md#globals). |
| [`InvalidGlobal`](https://psalm.dev/docs/running_psalm/issues/InvalidGlobal/) in a template | `global $post;` is outside of a function. [Suppress it](#silence-an-issue) for the directory with your templates. |
| [`UndefinedPropertyFetch`](https://psalm.dev/docs/running_psalm/issues/UndefinedPropertyFetch/) of `WP_Error` | A function such as `get_term()` can return an error. Check `$term instanceof WP_Term` first. |
| [`UnresolvableInclude`](https://psalm.dev/docs/running_psalm/issues/UnresolvableInclude/) | The path has a variable or the result of a function. A literal path after a constant, such as `MY_PLUGIN_DIR . 'inc/admin.php'`, is not reported. Psalm follows the file only with `__DIR__ . '/inc/admin.php'`. |
| [`MissingOverrideAttribute`](https://psalm.dev/docs/running_psalm/issues/MissingOverrideAttribute/) | Add `#[\Override]` to the method, or set `ensureOverrideAttribute="false"` in `psalm.xml`. |
| [`PossiblyUnusedMethod`](https://psalm.dev/docs/running_psalm/issues/PossiblyUnusedMethod/), [`UnusedClass`](https://psalm.dev/docs/running_psalm/issues/UnusedClass/) | WordPress uses some code by name, such as `column_title()` of a list table. Add `@psalm-api` to the docblock of the class. |
| [`UnusedParam`](https://psalm.dev/docs/running_psalm/issues/UnusedParam/), [`PossiblyUnusedParam`](https://psalm.dev/docs/running_psalm/issues/PossiblyUnusedParam/) | A hook callback needs only a later argument. Start the name of the unused parameter with `_`, such as `$_post_id`. |
