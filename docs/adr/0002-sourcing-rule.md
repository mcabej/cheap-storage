# ADR-0002: Take data only where a source's terms or official API allow it

- Status: Accepted
- Date: 2026-12-10

## Context

Cheap Storage lists HDD, SSD and RAM deals from retailers, marketplaces and deal sites. It starts private, for Joshua and a few friends, and may go public later. Most UK sources ban scraping in their terms, and several block automated clients at the network edge. The source register in `docs/sources.md` records, as of 2026-12-10, what each UK source's terms, `robots.txt` and official APIs allow.

## Decision

We will scrape a source only when its terms allow it. If its terms ban scraping, we will use its official API. If it has no official API, we will leave it out. Terms that say nothing about automated access do not allow scraping. An affiliate network's product feed counts as an official API. `robots.txt` limits what we may scrape but never permits scraping on its own.

Every source gets an entry in `docs/sources.md` before any code fetches from it. An importer obeys that entry's limits, such as rate limits, retention, freshness, link handling and whether its data may be shown publicly.

## Consequences

The first UK sources are the pricepergig API and the eBay Browse API. Amazon, CeX, Ebuyer, CCL, HotUKDeals and Gumtree are excluded. Scan, Overclockers and Bargain Hardware wait on affiliate approval. Coverage is thinner than scraping would give, and some sources need accounts that only Joshua can create. In exchange, no source can fairly object to how we got its data. When the product goes public, only the sources limited to personal use, such as pricepergig, need rework.

## Alternatives considered

| Option                                                    | Why it lost                                                                                                                     |
| --------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------- |
| Scrape anything `robots.txt` allows                       | `robots.txt` is a crawler convention, not a licence. Most terms ban it anyway.                                                  |
| Treat terms that say nothing about scraping as permission | Silence is not consent. It would bring in Scan, Overclockers and Bargain Hardware now, but it leaves us exposed if they object. |
| Use sites' undocumented internal JSON APIs                | They are unofficial, unlicensed and change without notice.                                                                      |
