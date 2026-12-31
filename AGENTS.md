# psalm-plugin-wordpress: working conventions

Only what the code doesn't show belongs here. Don't describe classes or directories.

Load the skill before the task:

- `code-review`: reviewing a PR or diff.
- `plugin-repro`: reproducing a bug, comparing a branch with `master`, or comparing Psalm or stubs versions.
- `ecosystem-diff`: a change of types, hooks or taint, to see its effect on real plugins.

## Priorities

1. No new false positives. A missed finding is acceptable.
2. Installation works with the README steps and no extra config (#94).
3. Simple code.

Fix the root cause. Name the layer that owns it (vimeo/psalm, php-stubs/\*, wp-hooks/wordpress-core) and report it
there. Don't hide a problem with a suppression or a baseline entry.

## Where things belong

- A stub annotation comes before a hook, a hook before a rewrite. Delete an override when php-stubs is the same or
  better (#95, #101).
- `src/Handler/` holds the classes that Psalm calls, one per topic. `src/Hooks/` is what they know about WordPress
  hooks. `Plugin.php` only wires them together: put no other logic there.
- Whatever depends on the default stubs must be off when `useDefaultStubs` is `false`: such a handler belongs in
  `Plugin::DEFAULT_STUBS_HANDLERS`, any other in `Plugin::HANDLERS`.
- Stubs of one topic get their own file in `stubs/`, listed in `Stubs::getOwnFiles()`.
- Only `Plugin`, the options in `psalm.xml` and the names of the issues are public. A new class is `@internal`.
- `compat/` has the class name that `psalm.xml` files from before 4.0 use. Nothing else belongs there.
- Composer ships the repository. A new development file needs an `export-ignore` line in `.gitattributes`.

## Psalm traps

- Stubs load in order and the last one wins. A redeclared function or method replaces the types of the php-stubs one as
  a whole. A function loses its taint annotations too, a method may keep them, so restate what you need and check the
  result (#95, #101, #102, #103). Start from the upstream docblock of the newest stubs and change only what is wrong.
  Other methods of a redeclared class stay.
- Psalm ignores an inline `@var` inside `define()`: the constant gets the type inferred from the value, which is `mixed`
  for the `$x = ...` form of `stubs/constants.php`. Use `/** @var bool */ const NAME = true;` (#91). A constant that a
  site configures needs a general type, or correct conditions on it are reported.
- `@property` tags of a stub class seal it, so undocumented magic properties are reported. `@psalm-no-seal-properties`
  reopens it (#92: plugins add `$wpdb->my_table`).
- Stub bodies are empty, so Psalm can't see that a method writes a property. It keeps the narrowed type across the call
  (#96, `$wpdb->last_error`).
- Without `@psalm-flow` a stubbed function drops every taint of its arguments (#102). An escape removes only the kinds
  it names.
- Several processes analyse the files. Static state filled during the analysis holds only what this worker has seen, so
  results depend on file order and `--threads`. Collect before the analysis (`AfterCodebasePopulated`), and test with
  one and several threads (#100).
- A type provider that is not sure returns `null` or a general type. A thrown exception ends the user's whole run (#93).
- Psalm's `Internal` classes change without notice. Use them only when there is no public API.

## WordPress traps

- `add_action()` and `add_filter()` pass 1 argument by default (`accepted_args`). A PHP user function without parameters
  ignores it, so such callbacks are correct (#97).
- `do_action( 'x' )` without arguments passes an empty string to the callback. Built-in PHP functions without parameters
  throw on it (#97).
- Hook names are often dynamic: concatenation, class constants, `__CLASS__`, variables, `match` (#93, #100). An unknown
  name means: don't check.
- A hook may be fired in another file, or later than it is subscribed (#100).
- Many globals are null in some requests, and correct code both checks them and reads them directly (`$post`, #96).
  Neither a nullable nor a non-null type is right, so leave them untyped.
- Helpers accept more than arrays: `wp_parse_args()` takes strings and objects (#98), `wp_list_pluck()` lists of
  objects (#101).

## Supported versions

The constraints in `composer.json`. Write PHP 8.2 syntax, as CI starts there. A stub override must be right with the
lowest and the newest allowed `php-stubs/wordpress-stubs`, because projects pin them to their WordPress version. When
support for old WordPress versions makes the code complex, only recent ones matter.

## Verify

- `composer cs-fix`, then `composer check` (code style, tests, Psalm on the plugin itself). CI
  (`.github/workflows/ci.yml`) is the source of truth.
- A test of a fix fails on `master` and passes on the branch: run it on both. Put it next to the existing tests of the
  topic.
- Every fix for a false positive has a nearby case that is still reported.
- Each worktree needs its own real `vendor/`: a symlinked one loads the plugin source of the other checkout.
  `composer.lock` is not committed, so copy it to the other worktree before `composer install`, or Psalm may differ.

## Pull requests

- Base `master`.
- The title is a Conventional Commits header, as release notes are built from the titles:
  `fix(hooks): accept callbacks without parameters`. Imperative, lowercase, no issue number, no final period. Say what
  changes for plugin users.
- `docs/` is also a site, built by Jekyll. A link to a file outside of it must be a full URL, and `{{` breaks the page.
- Change the README only for user-visible behavior, without dashes as punctuation.

### Description

As short as possible: one sentence with what is wrong, as a user sees it, then the code before and after.

````markdown
Psalm reports a filter callback that returns `false` to cancel a redirect.

**Before**
```php
add_filter( 'redirect_canonical', '__return_false' ); // InvalidScalarArgument
```

**After**
```php
add_filter( 'redirect_canonical', '__return_false' ); // no issue
```

Other filters, such as `the_title`, still report `false`.

Fixes #123
````

- The example is code of a test in the PR that fails on `master`.
- Show what a user with the `psalm.xml` of `psalm --init . --error-level=4` gets. The tests differ: error level 1 and `reportAllUnknownHooks`.
- "After" has only the lines whose result changes.
- Several bugs: a `###` heading with its own example for each.
- No PHP to show (docs, config, CI, refactoring): one or two sentences.
- After the example, one line for each limit or side effect that a user has to know.
- `Refs #123` instead of `Fixes #123` if a part of the issue stays open.
- Nothing else: no implementation, motivation, numbers, test plan or process history.
