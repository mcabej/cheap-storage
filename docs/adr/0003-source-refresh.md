# ADR-0003: Sources refresh through adapters, in short self-queuing jobs

- Status: Accepted
- Date: 2026-12-10

## Context

Slice 1 (KB-14) brings in the first Source, pricepergig, and the pattern it sets will be copied by every later Source: eBay UK, Scan, Overclockers, Bargain Hardware and CeX in the UK, then Germany, Austria and Sweden. Each Source has its own limits in docs/sources.md.

On 2026-12-10 pricepergig's API held 16,311 UK HDD and SSD rows: 3,089 HDD and 2,249 SSD on amazon.co.uk, 10,713 HDD and 260 SSD on ebay.co.uk. It returns at most 50 rows a request and allows 30 requests a minute, so one full Refresh needs about 330 requests and at least 11 minutes. The `database` queue in `config/queue.php` hands a job to another worker when it has run for 90 seconds (`retry_after`). A job that ran for the whole Refresh would therefore run twice at once and break the rate limit.

pricepergig's terms also say its data must not be kept for more than 24 hours, and its rows must not be shown to anyone but Joshua.

## Decision

We will fetch each Source through an adapter that implements `App\Sources\SourceAdapter`. An adapter returns one page of `ListingData` and a cursor for the next page, and states the least time between two requests. `App\Sources\ListingRecorder` stores the listings the same way for every Source. `Source::adapter()` maps a Source's slug to its adapter.

A Refresh runs as a chain of `RefreshSource` jobs. Each job fetches pages, sleeping between requests, and starts no new page after 20 pages or 30 seconds. It then queues the next job from the cursor where it stopped. With a 10-second HTTP timeout and two retries, the slowest last page still ends inside the job's 80-second timeout, which sits inside `retry_after`. `Source::claimRefresh()` starts a Refresh with one conditional update that sets `sources.refresh_started_at` and a new `sources.refresh_id`, so two callers can never both start one, and a Refresh older than two hours counts as dead and can be taken over. Every job carries the `refresh_id`. Before each page and before it queues the next job, a job checks that its Refresh is still the running one and that the Source is still switched on, and otherwise it stops. A job left over from a dead Refresh therefore never runs alongside the Refresh that took over.

Each Source's limits that code must enforce live in its row in the `sources` table: `is_enabled`, `is_private_only`, `retention_hours` and `keeps_price_history`. Migrations insert the Markets and Sources, so a fresh install needs no seeder before its first Refresh.

## Consequences

- Adding a Source means writing an adapter, adding a migration that inserts its row, and adding it to `Source::adapter()`.
- A failed page retries three times. After that the Refresh stops until the next scheduled one, and the Listings it did not reach age out under Retention.
- Paging pricepergig by row id, not offset, means rows that appear or vanish during a Refresh don't shift later pages.
- A Source's limits change by a migration or by `source:enable` and `source:disable`, not by editing code.
- Every page of the app is behind login, which is how `is_private_only` Sources stay private today. Registration is still open, so a public deploy would show pricepergig's data to anyone who registers. Before any public deploy, either close registration or hide `is_private_only` Sources from everyone but Joshua.

## Alternatives considered

| Option                                       | Why it lost                                                                                                         |
| -------------------------------------------- | ------------------------------------------------------------------------------------------------------------------- |
| One job that fetches the whole Refresh       | It runs for 11 minutes or more, past the queue's 90-second `retry_after`, so a second worker would start it again.  |
| Raise `retry_after` to cover a whole Refresh | It delays the retry of every other job that crashes by as long, and a larger Source would need it raised again.     |
| One job per page, queued with a delay        | 330 jobs per Refresh, and the `sync` queue ignores delays, so the rate limit would need enforcing elsewhere anyway. |
| Source limits in a config file               | The limits and the listings' foreign key would live in two places that can disagree.                                |
