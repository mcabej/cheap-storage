# Domain glossary

This file defines the words this product uses for its domain. Code, tests, database tables, routes, and UI copy use these words and not their synonyms.

Each entry has three parts:

- The term, as a heading.
- One paragraph that defines the term for this product.
- An `_Avoid_:` line that lists synonyms nobody uses for the term.

Add a term when you introduce a new domain concept. If two words compete for one concept, pick one, define it here, and list the other under `_Avoid_`.

The entry below is an example from the starter kit. Replace it with the terms of your product.

## User

A person who has registered and can sign in with a password or a passkey. Fortify creates a User at registration. The `users` table stores each User, and `App\Models\User` represents one in code.

_Avoid_: account, member.

## Source

A website or API that Cheap Storage takes listings from, such as pricepergig or eBay UK. Each Source has an entry in the source register, `docs/sources.md`, that says how Cheap Storage may get its data and whether that data may be shown publicly.

_Avoid_: provider, feed, site, retailer (a retailer can be a Source, but not every Source is a retailer).

## Market

A country that Cheap Storage covers, with the currency its prices are in, such as the United Kingdom in GBP. Each Listing belongs to one Market. The `markets` table stores each Market, and its `code` is a short lowercase name such as `uk`.

_Avoid_: region, country, locale.

## Shop

The website where a Listing can be bought, such as `amazon.co.uk` or `ebay.co.uk`. A Source can report Listings from several Shops: pricepergig reports Listings from both Amazon UK and eBay UK. A Listing stores its Shop as the Shop's domain.

_Avoid_: marketplace, store, merchant, retailer.

## Listing

One offer of one drive at one Shop, as a Source reported it, with its price, capacity, type and condition. Its price per terabyte is its price divided by its capacity in decimal terabytes. Prices are stored in minor units of the Market's currency, such as pence. A Listing keeps the Source's raw record so that cleaning can run again without fetching again. The `listings` table stores each Listing.

_Avoid_: offer, deal, product, item.

## Refresh

One pass that fetches every Listing a Source reports and stores it. A Refresh marks each Listing it sees with the time it saw it. The scheduler starts a Refresh of every enabled Source every six hours, and `php artisan source:refresh` starts one by hand.

_Avoid_: sync, import, crawl, scrape (scraping is one way a Source's adapter can fetch).

## Retention

How long a Source's Listings may be kept after a Refresh last saw them. `sources.retention_hours` holds it, and `php artisan listings:prune` deletes Listings older than it every minute. A Source without Retention keeps its Listings until they are removed some other way.

_Avoid_: TTL, expiry, cache time.

## Price history

The prices a Listing has had, one entry for each change, in the `listing_prices` table. A Source records Price history only when `sources.keeps_price_history` is on. pricepergig's terms forbid keeping its data, so it records none.

_Avoid_: price log, price changes.

## Private only

Said of a Source whose data may be shown only to Joshua, such as pricepergig under its personal-use API terms. `sources.is_private_only` marks it, and docs/sources.md gives the reason under "Show publicly?".

_Avoid_: personal, internal, hidden.
