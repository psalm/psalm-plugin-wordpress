# Tests

Each file in `tests/psalm/<suite>/fixtures/` is one test. Psalm analyses it with the plugin, and
[`psalm-tester`](https://github.com/psalm/psalm-tester) compares the issues with the `// error:` comments.

```bash
composer test                                                               # everything
composer test:psalm                                                         # every suite
composer test:psalm -- tests/psalm/taint                                    # one suite
composer test:psalm -- tests/psalm/default/fixtures/Wpdb/OutputModes.php    # one fixture
composer test:psalm -- --filter=shortcode                                   # path or title matches
composer test:phpunit                                                       # the PHPUnit tests
```

A fixture that uses the declarations of another file is a directory, such as `fixtures/Hooks/Order/ClassConstants`: run
the directory.

## Writing a fixture

Add a file to the directory of its topic. The comment on the `<?php` line says what Psalm has to do.

```php
<?php // wp_parse_args() keeps the passed value

namespace ParseArgs\PassedValue;

use function Psalm\Testing\assertType;

assertType("array{foo: 'passed'}", wp_parse_args(['foo' => 'passed'], ['foo' => 'default']));
```

* The namespace is the path. A fixture about the global namespace, such as one with string callbacks, stays global and
  prefixes its names.
* `// error: Type "part of the message"` expects that issue on the line. An error without a comment fails.
* `assertType('T', $value)` compares the exact inferred type.
* `vendor/bin/psalm-tester bless <fixture>` fills in `assertType('?', $value)` and `// error: ?`. Check what it writes.

## Hook names

The hooks of all fixtures of a suite are collected before the analysis, so each fixture needs hook names of its own. A
dynamic name is a pattern for the whole suite: `$group . '/' . $event` matches every hook with a slash, and
`'prefix_' . $name` every `prefix_*`. No hook that expects `HookNotFound` may match one.

## WordPress versions

In `minimum-version`, a name or version that silences `RequiresNewerWordPress` does so for the whole suite. Such a fixture
needs a WordPress version of its own, which no other fixture reports. 6.9 is the newest one that the lowest stubs have.

## Suites

| Suite             | For                                                          |
|-------------------|--------------------------------------------------------------|
| `default`         | types and issues, with `reportAllUnknownHooks`               |
| `minimum-version` | `RequiresNewerWordPress`, with `minimumWordPressVersion` 5.0 |
| `taint`           | the same plugin with `runTaintAnalysis`, `Tainted*`          |
| `unknown-hooks`   | `HookNotFound` without `reportAllUnknownHooks`, the default  |

## PHPUnit

Only for what a fixture cannot do. `PsalmProcessTest` runs Psalm with a config or a number of threads of its own.
`IssuePagesTest` tests the pages in `docs/issues/`. Every other class tests the class of `src/` that it is named after.

In `docs/issues/`, Psalm analyses each `php` block as a file of one project, so a function can be declared only once in all
pages. `// Issue: message` above the code, on one line or several, expects exactly this issue. Any other issue fails.

Tests use attributes, never docblock metadata: `#[Test]` on a snake_case method without the `test` prefix, and
`#[CoversClass]` or `#[CoversNothing]` on the class.
