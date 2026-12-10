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

## shadcn v4 components import the `cn` package (2026-12-10)

**What happened:** KB-14 needed the shadcn `table` and `pagination` components. Their registry items list `cn` as an npm dependency, and their source imports `cn` from `"cn"`, not from `@/lib/utils`. `cn` was not in `package.json`, so the slice waited on a separate allowlist pull request before the listings page could build.
**Why it went wrong:** The slice was planned as if a shadcn component could be added straight away. The kit's components predate the `cn` package, so nothing in the repository hinted that a new component would need a new dependency.
**Next time:** At the start of a slice that needs a shadcn component, run `npx shadcn@4 view <name>` and raise any missing package with the human first, so the allowlist pull request merges while the rest of the slice is built.

## pricepergig rows differ by marketplace (2026-12-10)

**What happened:** The first live refresh stored 5,338 Amazon UK listings and no eBay UK listings, though pricepergig had about 11,000 eBay UK rows. Amazon UK rows give the currency as `£` and eBay UK rows give it as `GBP`, and the adapter accepted only `£`. eBay UK rows can also have the condition `Open Box`, which the adapter didn't know. Every test passed, because the test rows were copied from an Amazon UK sample.
**Why it went wrong:** The adapter skips rows it can't map without saying so, and its fixtures came from a sample of one marketplace.
**Next time:** Before you write an adapter, sample rows from every marketplace or category it covers, and list the distinct values of each field the mapping checks. After the first live refresh, compare the stored counts with the Source's own counts.

## `shadcn add` uses pnpm and offers to replace kit components (2026-12-10)

**What happened:** `npx shadcn@4 add table pagination` installed packages with pnpm, wrote a `pnpm-lock.yaml`, and left `package-lock.json` unchanged. `pagination` lists the registry `button` as a dependency, so `add` also installed the `radix-ui` umbrella package and offered to overwrite the kit's `button.tsx`. The pagination component needs only `buttonVariants` from the kit's button, so `radix-ui` was not needed, and the install had to be undone and redone.
**Why it went wrong:** The kit ships `pnpm-workspace.yaml`, and shadcn picks pnpm when it sees that file. shadcn installs the npm dependencies of every registry item it resolves, including the items it will not write because the file already exists.
**Next time:** Answer no when `add` offers to overwrite a kit component, and keep only the packages the written files import. Afterwards delete `pnpm-lock.yaml`, then run `npm install` so that `package-lock.json` records the change.
