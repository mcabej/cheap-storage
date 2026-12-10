# Learnings

This file records mistakes and decisions that caused rework, so that nobody repeats them.

Append each entry at the end of the file in this format:

```markdown
## <short title> (<YYYY-MM-DD>)

**What happened:** ...
**Why it went wrong:** ...
**Next time:** ...
```

## Locked packages can cap the PHP version (2026-12-03)

**What happened:** The image was moved to PHP 8.6, but two locked packages refused 8.6. `brianium/paratest` 7.20.0, which Pest 4 pulls in, allows only `~8.3.0 || ~8.4.0 || ~8.5.0`, and no paratest release for PHPUnit 12 allows 8.6. `nette/schema` 1.3.6, which Laravel needs through `league/commonmark`, allows only `8.1 - 8.5`, so the image's `composer install --no-dev` would have failed too. The fix was to upgrade to Pest 5 and PHPUnit 13, update `nette/schema`, and run 8.6 everywhere.
**Why it went wrong:** Only `composer.json` and Laravel's PHP constraint were checked. A first scan of `composer.lock` looked for `<` and `~` and missed the hyphen range `8.1 - 8.5`.
**Next time:** Before you raise the PHP version, resolve the lock on the new version instead of reading constraints. Run `composer update --dry-run` in the new PHP image, or check every `php` constraint in `composer.lock`, including `packages-dev` and hyphen ranges.
