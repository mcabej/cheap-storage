# ADR-0002: Scrape only where terms don't ban it, otherwise use the official API

- Status: Accepted
- Date: 2026-12-10

## Context

Cheap Storage lists HDD, SSD and RAM deals from retailers, marketplaces and deal sites. For now Joshua is its only user. It may go public later. Most UK sources ban scraping in their terms, and several block automated clients at the network edge. The source register in `docs/sources.md` records, as of 2026-12-10, what each UK source's terms, `robots.txt` and official APIs allow.

## Decision

We will scrape a source only when its terms allow it. If its terms ban scraping, we will use its official API. If it has no official API, we will leave it out. Terms that say nothing about automated access or copying count as allowing scraping; Joshua decided this on 2026-12-10. Terms that ban copying or downloading the site's content count as banning scraping. An affiliate network's product feed counts as an official API. An undocumented JSON endpoint that a site's own pages load is never an official API. Reading it counts as scraping, so it follows the scraping rules. When we scrape, we stay inside `robots.txt`, honour any crawl delay, and never get around bot protection such as a Cloudflare challenge.

Every source gets an entry in `docs/sources.md` before any code fetches from it. An importer obeys that entry's limits, such as rate limits, retention, freshness, link handling and whether its data may be shown publicly.

## Consequences

The first UK sources are the pricepergig API, the eBay Browse API, and scrapers for Scan, Overclockers, Bargain Hardware and CeX. Amazon, Ebuyer, CCL, HotUKDeals and Gumtree are excluded. A site that changes its terms to ban scraping drops out, so the register is re-checked before each importer is built. Scraped data and pricepergig's personal-use data are fine while Joshua is the only user. Before the product goes public, each of those sources needs a fresh decision about public display.

## Alternatives considered

| Option                                                    | Why it lost                                                                                                                           |
| --------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------- |
| Scrape anything `robots.txt` allows                       | `robots.txt` is a crawler convention, not a licence. Most terms ban it anyway.                                                        |
| Treat terms that say nothing about scraping as a ban      | It would leave Scan, Overclockers and Bargain Hardware waiting on affiliate programmes, which need a public site to join.             |
| Treat sites' undocumented JSON endpoints as official APIs | They are unofficial and unlicensed, and they change without notice. Reading one is scraping, so it is allowed only where scraping is. |
