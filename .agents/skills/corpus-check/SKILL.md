---
name: corpus-check
description: Use when a change touches types, stubs, hooks or taint, to compare the issues Psalm reports on real WordPress plugins with and without it.
---

# Corpus check

`run.sh <plugin checkout> <output dir>` runs Psalm with that checkout's plugin over pinned commits of real plugins. It
needs git, jq and a `vendor/` in the checkout.

```shell
git fetch origin
base=$(mktemp -d) out=$(mktemp -d)
git worktree add --detach "$base" origin/master
cp composer.lock "$base"/ && composer install -d "$base"
.agents/skills/corpus-check/run.sh "$base" "$out/base"
.agents/skills/corpus-check/run.sh . "$out/branch"
diff "$out/base/types.txt" "$out/branch/types.txt"
diff "$out/base/issues.txt" "$out/branch/issues.txt"
git worktree remove "$base"
```

A run takes about 40 seconds. The first one also fetches the plugins into `$PSALM_WP_CORPUS`, by default
`~/.cache/psalm-plugin-wordpress-corpus`.

## Reading the result

- A crash of Psalm is a `CRASH` line in `issues.txt` and a non-zero exit code. That plugin was not checked. two-factor
  crashes until #93 is merged.
- Read samples of every issue type that grew. A new issue on correct code blocks the PR.
- A more precise type may turn `Mixed*` issues into a real one.

## Threads

`run.sh` analyses with one thread. With several, two runs of the same checkout differed in about 50 lines, mostly
`HookNotFound`, because of the hook order (#100). So a bug that needs several threads does not show here.
