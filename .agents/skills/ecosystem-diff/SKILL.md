---
name: ecosystem-diff
description: Use when a change touches types, stubs, hooks or taint, to compare the issues Psalm reports on real WordPress plugins with and without it.
---

# Ecosystem diff

`tests/ecosystem/run <branch>` runs Psalm on the pinned projects of `tests/ecosystem/apps.yml`, with the plugin of the
branch and of its merge base, and prints the differences as markdown. It needs git, PHP, Composer and yq 4, and compares
commits, so commit first.

```shell
tests/ecosystem/run my-branch                                 # the group `default`
tests/ecosystem/run --apps "hooks acf" my-branch              # also a group and a project
tests/ecosystem/run --apps help my-branch                     # lists groups and projects
tests/ecosystem/run origin/chore/psalm-tester vs my-branch    # a stacked branch against its base
tests/ecosystem/run --self-check my-branch                    # the same commit twice
```

The same report is a comment on the pull request, for `/ecosystem-diff` with what follows `--apps`. The tool is
[psalm/ecosystem-diff](https://github.com/psalm/ecosystem-diff), at the commit that `.github/workflows/ecosystem-diff.yml`
pins. `ECOSYSTEM_DIFF_DIR=<checkout>` uses another version of it.

## Reading the result

- ❌ and 💥 mark a project that was not compared, with the crash of Psalm or the step that failed.
- The line above the table names the stubs whose version differs between the two sides. Then a new issue can come from
  the stubs instead of the code of the branch.
- Read samples of every issue type that grew. A new issue on correct code blocks the PR. The report lists 10 per
  project, all are in the directory that the command prints.
- A more precise type may turn `Mixed*` issues into a real one.

## Threads

`apps.yml` sets four threads. A handler that depends on the order of the files gives other issues in every run then
(#100), and the report shows them as a difference of the branch. When a difference makes no sense, run `--self-check`
on the branch: it must exit with 0. Run it also after a project is added.
