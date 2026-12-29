---
name: code-review
description: Use when reviewing a pull request or diff of psalm-plugin-wordpress, especially stubs, hook handling, type providers, taint annotations or Composer constraints.
---

# Code review

`AGENTS.md` holds the rules. This file adds what a reviewer checks on top.

## Procedure

1. Classify every changed file: stub, hook handling, type provider, config option, test, docs, CI, Composer.
2. Check every claim about types or behavior in `vendor/php-stubs`, `vendor/vimeo/psalm` or the WordPress source, never
   from memory.
3. Report a finding only with a concrete WordPress snippet that breaks and the smallest fix.

## Checks

- Compare each stub override with the upstream docblock: narrower parameters, lost types, lost optional or variadic
  parameters.
- Calls with named arguments, unpacked arguments, first-class callables and missing arguments.
- `useDefaultStubs` and `useDefaultHooks` set to `false`.
- A new or changed Composer constraint keeps installation easy.
- README examples behave as the README says.

## Do not flag

- Code style.
- What CI reports.
- The `// phpcs:` lines in stubs.
- A missed finding that the PR names as a limit.
