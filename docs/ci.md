# Continuous integration

The [README](../README.md#continuous-integration) has a complete workflow for GitHub Actions. This page shows how to change it, and what to use on other systems.

## Psalm in its own directory

If you installed Psalm [in `tools/psalm`](configuration.md#psalm-in-its-own-directory), replace the last two steps of the workflow with these three:

```yaml
      - run: composer install --no-interaction
      - run: composer install --no-interaction --working-dir=tools/psalm
      - run: ./tools/psalm/vendor/bin/psalm --output-format=github
```

## GitHub code scanning

Code scanning lists the issues in the Security tab of the repository. It works in public repositories, private ones need GitHub Code Security.

In the workflow of the README, replace `permissions`:

```yaml
permissions:
  contents: read
  security-events: write
```

Then replace the last step, which runs Psalm, with these two:

```yaml
      - run: ./vendor/bin/psalm --output-format=github --report=psalm.sarif --report-show-info=false
      - uses: github/codeql-action/upload-sarif@v4
        if: ${{ !cancelled() }}
        with:
          sarif_file: psalm.sarif
```

* `if: ${{ !cancelled() }}` uploads the report also when Psalm finds errors and its step fails.
* `--report-show-info=false` leaves out the issues of the [baseline](../README.md#existing-code). Without it, they are uploaded as notes.

## GitLab

Psalm writes a code quality report. `when: always` keeps it when Psalm finds errors and the job fails:

```yaml
psalm:
  script:
    - composer install --no-interaction
    - ./vendor/bin/psalm --report=codeclimate.json --report-show-info=false
  artifacts:
    when: always
    reports:
      codequality: codeclimate.json
```

The job needs an image with PHP 8.2 or newer and Composer.

## Other systems

Run `./vendor/bin/psalm`. The exit code is 2 if Psalm finds errors and 0 if it finds none. For a report, add `--output-format=checkstyle` or `--output-format=junit`.

You don't need to keep Psalm's [cache](https://psalm.dev/docs/running_psalm/caching/) between runs, it only saves the time to parse the files.
