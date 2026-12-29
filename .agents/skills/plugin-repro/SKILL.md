---
name: plugin-repro
description: Use when reproducing a plugin bug from the CLI, comparing a branch with origin/master, or comparing Psalm or WordPress stubs versions.
---

# Plugin repros and version comparisons

## Scratch project

1. Make a directory outside the repository with `src/repro.php` and this `psalm.xml`. Add no `composer.json`: Psalm then
   asks for a `vendor/` next to it.

   ```xml
   <?xml version="1.0"?>
   <psalm errorLevel="1" findUnusedCode="false">
       <projectFiles><directory name="src"/></projectFiles>
       <plugins><pluginClass class="Psalm\WordPressPlugin\Plugin"/></plugins>
   </psalm>
   ```

2. In that directory run `<checkout>/vendor/bin/psalm --no-cache --no-progress --output-format=compact`. The path
   decides which checkout's plugin is loaded.
3. Exit code 0 is clean and 2 means issues. Anything else means the analysis did not complete.

## Branch against base

In the repository:

```shell
git fetch origin
base=$(mktemp -d)
git worktree add --detach "$base" origin/master
cp composer.lock "$base"/ && composer install -d "$base"
```

Run both checkouts' `vendor/bin/psalm` on the same scratch project. Afterwards `git worktree remove "$base"`.

## Psalm and stubs versions

Change versions in a throwaway worktree, not in the one you work on:

```shell
composer update --with 'php-stubs/wordpress-stubs:6.0.*' php-stubs/wordpress-stubs # oldest stubs
composer update -W --with 'vimeo/psalm:7.48.*' vimeo/psalm                         # oldest Psalm
composer update                                                                    # newest of both
```

Take the lower bounds from `composer.json`. Before trusting a result, check `vendor/bin/psalm --version` and
`composer show php-stubs/wordpress-stubs`.
