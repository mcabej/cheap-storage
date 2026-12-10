# Source register

This register records, for each source, how Cheap Storage may get its data. ADR-0002 sets the rule:

1. Scrape a source only when its terms allow it. Terms that say nothing about automated access or copying count as allowing it.
2. If its terms ban scraping or copying, use its official API. An affiliate network's product feed counts as an official API.
3. If it has no official API, leave it out.

A scraper stays inside the source's `robots.txt`, honours any crawl delay, and never gets around bot protection. Where a position is unclear, the entry says so rather than guessing.

Joshua is the only user for now, so "Show publicly?" records what would apply if the app went public. It doesn't limit personal use.

This first pass covers UK sources. Every entry was checked on **2026-12-10** by reading the live terms, `robots.txt` and developer or affiliate pages. Re-check an entry before you build its importer, and update its date.

## Summary

| Source           | Terms on automated access                        | Official API or feed                                  | Access method                                            | Show publicly?                                  |
| ---------------- | ------------------------------------------------ | ----------------------------------------------------- | -------------------------------------------------------- | ----------------------------------------------- |
| pricepergig      | Banned without written permission                | Yes: free PostgREST API, no key                       | **API**, personal use                                    | No, unless pricepergig gives written permission |
| eBay UK          | Banned without eBay's permission                 | Yes: Browse API (developer account, partner approval) | **API** (Browse), once the developer account is approved | Yes, with conditions                            |
| Amazon UK        | Banned without written consent                   | Creators API (needs Associates final acceptance)      | **Excluded for now**: revisit later                      | Only under the Associates licence               |
| Scan             | Silent                                           | No API; Awin affiliate programme                      | **Scrape** category pages                                | Not decided                                     |
| Overclockers UK  | Silent                                           | No API; Awin affiliate programme                      | **Scrape** category pages                                | Not decided                                     |
| Bargain Hardware | Silent                                           | No API; Tradedoubler affiliate programme              | **Scrape** category pages, 10 s apart                    | Not decided                                     |
| CCL              | Not read: behind a Cloudflare challenge          | None confirmed                                        | **Excluded**: not pursued                                | Unclear                                         |
| Ebuyer           | Copying or downloading banned without permission | None confirmed (Partnerize programme unverified)      | **Excluded**                                             | No                                              |
| CeX              | Silent; claims its data compilations             | No (its internal API is undocumented)                 | **Scrape** the JSON its product pages load               | No                                              |
| HotUKDeals       | Reuse banned without authorisation               | No public API; deals RSS not licensed                 | **Excluded**                                             | No                                              |
| Gumtree          | Banned without express written permission        | No read API                                           | **Excluded**                                             | No                                              |

## Decisions

Joshua made these on 2026-12-10:

- **pricepergig.** Joshua is the only user, which fits its personal-use terms. Keep using it.
- **eBay.** Joshua is applying for an eBay developer account.
- **Amazon.** Revisit later.
- **Silent terms.** They count as allowing scraping, so Scan, Overclockers and Bargain Hardware are scraped. The affiliate programmes aren't needed.
- **CeX.** Added. Its terms are silent on scraping, so it is scraped like Scan, Overclockers and Bargain Hardware.
- **CCL.** Not pursued. Its terms sit behind a Cloudflare challenge, which also blocks automated clients, so it stays excluded.

Still open:

1. **eBay next to other retailers.** eBay's API licence says eBay content "may not be co-mingled or combined with non-eBay Content" and must be "visually isolated from third-party listings". So listings from the Browse API can't sit in one price-sorted table with other retailers. pricepergig's eBay UK rows come under pricepergig's terms, not eBay's API licence, so they can go in the shared view.
2. **Written permission.** HotUKDeals, Gumtree and Ebuyer could each be asked for written permission. Without it they stay excluded.

## pricepergig

- **Terms on automated access.** The [Terms of Service](https://pricepergig.com/en/articles/terms-of-service), §6, say you must not "Use automated tools, bots, or scrapers to access the Website without written permission" or "Copy, reproduce, or redistribute my content without written permission". English law applies.
- **robots.txt.** [`robots.txt`](https://pricepergig.com/robots.txt) has `User-agent: *` and `Allow: /`. Only `/admin/` and the digest pages are disallowed. The Terms of Service still ban scrapers.
- **Official API.** Yes. The [API page](https://pricepergig.com/en/api) documents `https://api.pricepergig.com/drives`: "Free · No authentication · JSON · 30 req/min · PostgREST API". Requests return at most 50 rows ("Max rows per request: 50"). A test request without a key returned 200, and `limit=80` returned 50 rows. An MCP server at `https://mcp.pricepergig.com/mcp` has the same limits.
- **API conditions** (all from the API page):
    - "This API is for individual personal use only."
    - "Always output the exact url field unchanged", because it carries affiliate tracking (UK links carry `tag=ppguk01-21`).
    - Data "must not be cached for longer than 24 hours".
    - Data "must not be used to develop, train, or improve machine learning models, large language models, or related technology".
    - The UK marketplaces are only `amazon.co.uk` and `ebay.co.uk`.
- **Coverage.** The `technology` values are HDD, SSD, Flash Drive, Memory Card and Tape Storage. **It has no RAM.**
- **Access method.** API, for personal use. Joshua is the only user. Respect 30 requests a minute and 50 rows a request. Keep rows for at most 24 hours. Show `url` unchanged.
- **Show publicly?** No. Anything beyond personal use needs written permission. pricepergig's [Partner Program](https://pricepergig.com/en/articles/partner-program) is a revenue share for promoting the site, not a data licence. Sharing it with other people would need that permission.
- **Checked.** 2026-12-10.

## eBay UK

- **Terms on automated access.** The [User Agreement](https://www.ebay.co.uk/help/policies/member-behaviour-policies/user-agreement?id=4259), §3, bans using "any robot, spider, scraper, data mining tools, data gathering and extraction tools, or other automated means to access our Services for any purpose, except with the prior express permission of eBay". It also bans bypassing "our robot exclusion headers".
- **robots.txt.** [`robots.txt`](https://www.ebay.co.uk/robots.txt) says automated access "without the express permission of eBay is strictly prohibited" and that approved integrations "must use our official API". It has `Disallow: /sch/` (search) with narrow exceptions. Item pages under `/itm/` are mostly allowed. AI crawlers, including ClaudeBot and GPTBot, get `Disallow: /`.
- **Official API.** Yes: the [Browse API](https://www.developer.ebay.com/api-docs/buy/browse/static/overview.html), `https://api.ebay.com/buy/browse/v1` (`item_summary/search`, `item`).
    - It needs an eBay account, a developer account, app keys and an OAuth client-credentials token. Send `X-EBAY-C-MARKETPLACE-ID: EBAY_GB`.
    - The [Buy API requirements](https://www.developer.ebay.com/api-docs/buy/static/buy-requirements.html) say production use "is intended for eBay partners only. You must apply for production access through the eBay Partner Network". eBay doesn't guarantee acceptance.
    - It filters by condition (`filter=conditions:{NEW|USED}`) and by one category per request (`category_ids`, from the Taxonomy API). The HDD, SSD and RAM category IDs are not looked up yet.
- **Licence conditions** ([API License Agreement](https://www.developer.ebay.com/join/api-license-agreement)):
    - The default limit is 5,000 Browse calls a day.
    - Listing data shown to users may be at most six hours older than eBay's own site. Other eBay content may be at most 24 hours old.
    - Delete content once eBay no longer shows it publicly.
    - eBay content "may not be co-mingled or combined with non-eBay Content" and must be visually isolated from third-party listings.
    - Don't use eBay content to compete with eBay, to "suggest or model prices", or to train ML models.
    - The eBay Partner Network is optional for basic use and needed to earn commission (`affiliateCampaignId` in `X-EBAY-C-ENDUSERCTX`).
- **Access method.** Browse API, once Joshua's developer account is approved. Keep Browse listings apart from other sources' listings in the UI.
- **Show publicly?** Yes, with conditions: six-hour freshness, ended listings removed, and eBay listings shown apart from other retailers'.
- **Unclear.** Whether we need Partner Network approval before using Browse in production. Whether a cross-retailer comparison counts as competing with eBay.
- **Checked.** 2026-12-10.

## Amazon UK

- **Terms on automated access.** The [Conditions of Use](https://www.amazon.co.uk/gp/help/customer/display.html?nodeId=201909000), last updated 28 November 2025, say: "you may not utilise any data mining, robots, or similar data gathering and extraction tools to extract (whether once or many times) for re-utilisation any substantial parts of the content of any Amazon Service, without our express written consent". The licence excludes "any collection and use of any product listings, descriptions, or prices".
- **robots.txt.** [`robots.txt`](https://www.amazon.co.uk/robots.txt) does not disallow search (`/s?`) or product pages (`/dp/`) for `User-agent: *`. It disallows offer listings (`/gp/offer-listing`) and blocks about 100 AI and scraping agents entirely. The Conditions of Use ban scraping regardless.
- **Official API.** The Product Advertising API 5.0 is deprecated. Its calls now return 403 with "Product Advertising API is deprecated. Please migrate to Creators API" ([notice](https://affiliate-program.amazon.com/creatorsapi/docs/en-us/paapiv5-deprecation)). Its replacement is the Creators API (`https://creatorsapi.amazon/catalog/v1`, OAuth client credentials, `x-marketplace: www.amazon.co.uk`).
    - It needs an Amazon Associates UK account with final acceptance. That takes "at least three" qualifying sales "within the first 180 days" ([help](https://affiliate-program.amazon.co.uk/help/node/topic/G7MJTPEP9NC3YKMG)), and personal orders don't count.
    - Associates sites must be publicly available.
    - Rate limits start at 1 request a second and 8,640 a day. Access ends after 30 days with no qualifying sales.
- **Licence conditions.**
    - Cache non-image content for at most 24 hours. Don't store images.
    - Show a timestamp and disclaimer next to prices refreshed less often than hourly.
    - The site's principal purpose must be advertising Amazon, and Program Content must not direct traffic to other retailers' sites. That conflicts with a comparison site.
    - The `condition` search parameter accepts only Any or New. Used offers would need filtering on our side.
- **Access method.** Excluded for now; Joshua will revisit it. Scraping is banned, and the Creators API is not reachable without a public site and three qualifying sales. Amazon UK listings still arrive through pricepergig's API.
- **Show publicly?** Only under the Associates licence, and possibly not next to other retailers.
- **Unclear.** No official page gives the PA-API retirement date. Whether a site that compares Amazon with other retailers can meet the "principal purpose" clause.
- **Checked.** 2026-12-10.

## Scan

- **Terms on automated access.** Silent. Scan publishes [terms of sale](https://www.scan.co.uk/terms-and-conditions) and [business terms](https://www.scan.co.uk/terms-and-conditions/business), but no website terms of use. Neither covers robots, scraping or copying content or prices.
- **robots.txt.** [`robots.txt`](https://www.scan.co.uk/robots.txt) has `User-agent: *` with only `Disallow: /et/`. Category, product and search pages are allowed. It blocks Dynamite Data, a price-monitoring firm, entirely.
- **Official API or feed.** No developer API. An [affiliate programme](https://www.scan.co.uk/affiliate-program) runs on Awin, programme 15473. It needs an Awin publisher account and Scan's approval. Neither page says whether a product feed comes with it. Commission is 1%, with a 30-day cookie. Only promotional material authorised by Scan may be used.
- **Access method.** Scrape category pages, such as `/shop/computer-hardware/solid-state-drives/all`, within `robots.txt`. There is no crawl delay, so keep to a polite rate. Product listings carry only about 25 KB of HTML, so prices may load through JavaScript; check before you build the importer.
- **Show publicly?** Not decided. The terms are silent, so that needs a fresh decision before the app goes public.
- **Used stock.** Clearance listings for SSDs, RAM and hard drives. No open-box category for storage or RAM.
- **Checked.** 2026-12-10.

## Overclockers UK

- **Terms on automated access.** Silent. The [terms and conditions](https://www.overclockers.co.uk/terms-and-conditions.html) cover sales only. The only copyright text is the footer, "Copyright © 2026 OCUK Limited".
- **robots.txt.** [`robots.txt`](https://www.overclockers.co.uk/robots.txt) disallows `/search`, `/contentsearch` and filter parameters (`prefn*`, `prefv*`, `pmin`, `pmax`, `srule`, `src`). Category and product pages are allowed.
- **Official API or feed.** No developer API. An [affiliate programme](https://www.overclockers.co.uk/affiliate-program.html) runs on Awin, programme 28821. It needs an Awin publisher account and approval. Its pages mention a link builder, banners and emails, but no product feed. Commission is 1–2%, with a 30-day cookie. The programme terms page on Awin returned 404.
- **Access method.** Scrape category pages, such as `/pc-components/computer-storage/...` and `/clearance/memory`, within `robots.txt`. Don't use `/search` or the filter parameters. There is no crawl delay, so keep to a polite rate.
- **Show publicly?** Not decided. The terms are silent, so that needs a fresh decision before the app goes public.
- **Used stock.** Yes: "B GRADE" clearance items, including RAM and storage.
- **Checked.** 2026-12-10.

## CCL

- **Terms on automated access.** Not read. Every CCL page except `robots.txt` returned 403 behind a Cloudflare challenge, including the terms and the affiliate page.
- **robots.txt.** [`robots.txt`](https://www.cclonline.com/robots.txt) disallows `/search`, `/comparison`, `/configurators/` and price and attribute filters. Category and product pages are allowed. The Cloudflare challenge blocks plain HTTP clients anyway.
- **Official API or feed.** None confirmed. Awin merchant 33037 is "not active". Third-party lists mention programmes on Impact and MCANISM; unverified.
- **Access method.** Excluded. Joshua decided not to pursue it. The Cloudflare challenge blocks automated clients, and we don't get around bot protection.
- **Show publicly?** Unclear.
- **Checked.** 2026-12-10.

## Ebuyer

- **Terms on automated access.** No clause on robots or scraping, but [terms and conditions](https://help.ebuyer.com/hc/en-gb/articles/6017071208735), §8.4, updated 2026-07-25: "The contents of this Website may not be copied, reproduced, modified, downloaded or used in any form without our prior written permission." The site now runs on Frasers Group's platform.
- **robots.txt.** [`robots.txt`](https://www.ebuyer.com/robots.txt) disallows `/search`, `/api/*`, `/graphql`, `/product-*`, `/productdetail/*` and sort and price filters. Category pages are allowed.
- **Official API or feed.** None confirmed. Awin profiles 2690 and 4358 are "not active", and the Webgains listing redirects. A third-party list says a Partnerize programme with product feeds is open; unverified.
- **Access method.** Excluded. §8.4 bars scraping, and no official API or feed is confirmed.
- **Show publicly?** No.
- **Unclear.** Whether the Partnerize programme exists and includes a feed.
- **Checked.** 2026-12-10.

## CeX

- **Terms on automated access.** Silent on scraping. The [terms](https://uk.webuy.com/site/terms), §11.1, say all content, "such as text, graphics, … data compilations, and software, is the property of CeX or its content suppliers". The page is rendered by JavaScript. The text was read through the content endpoint the page itself calls.
- **robots.txt.** [`robots.txt`](https://uk.webuy.com/robots.txt) disallows `/buy`, `/search*?stext=`, `/*search*?page=`, `/user`, `/basket` and `/_nuxt`.
- **Official API or feed.** No. The site calls an undocumented internal API (`wss2.cex.uk.webuy.io`), which is not an official API. No developer portal and no affiliate programme were found.
- **Access method.** Scrape. Joshua added CeX on 2026-12-10.
    - Product pages carry no prices in their HTML. The browser loads each product from `https://wss2.cex.uk.webuy.io/v3/boxes/{id}/detail`, which returns JSON with `boxName`, `categoryName`, `sellPrice` and `outOfStock`. That host's `robots.txt` is empty, so nothing is disallowed. Read that JSON, as the page itself does, at a polite rate. A test request on 2026-12-10 returned 200 with no key.
    - Find product IDs through the product sitemaps listed in [`sitemap.xml`](https://uk.webuy.com/sitemap.xml). Each one is about 14 MB and covers every category, so filter to storage and RAM. Don't use `/search?stext=` or paginated search pages, which `robots.txt` disallows.
    - The endpoint is undocumented and can change without notice, so the importer must fail loudly when its shape changes.
    - A product's ID suffix and name carry its grade, such as A, B or C, which changes the price.
- **Show publicly?** No. The terms claim CeX's "data compilations", so public display needs CeX's permission. That doesn't limit personal use.
- **Checked.** 2026-12-10.

## Bargain Hardware

- **Terms on automated access.** Silent. The [terms and conditions](https://www.bargainhardware.co.uk/terms-conditions/) cover sales only. The footer says "© Copyright 1st Technologies LTD 2026. All rights reserved."
- **robots.txt.** [`robots.txt`](https://www.bargainhardware.co.uk/robots.txt) is Cloudflare-managed:
    - `User-agent: *` with `Content-Signal: search=yes,ai-train=no,use=reference`, `Allow: /` and `Crawl-delay: 10`.
    - It disallows `/catalogsearch/`, `/catalog/category/view/` and query parameters such as `?q=`, `?price=` and `?order=`.
    - AI crawlers are blocked entirely.
- **Official API or feed.** No developer API. An affiliate programme runs on Tradedoubler, programme 393448. It lists price comparison as an allowed media type and allows deep links. It needs a Tradedoubler publisher account, a website and approval. No product feed is confirmed. "As of November 2025, commission is not payable" on standalone RAM, HDD and SSD product groups.
- **Access method.** Scrape category pages within `robots.txt`, at most one request every 10 seconds (`Crawl-delay: 10`). Don't use `/catalogsearch/`, `/catalog/category/view/` or the query parameters it disallows. The data must not train AI models (`ai-train=no`).
- **Show publicly?** Not decided. The terms are silent, so that needs a fresh decision before the app goes public.
- **Used stock.** Yes. The whole range is refurbished.
- **Checked.** 2026-12-10.

## HotUKDeals

- **Terms on automated access.** The [terms and conditions](https://www.hotukdeals.com/page/terms-and-conditions), last updated 6 October 2026, don't mention scraping but restrict reuse:
    - §4.1 lists as misuse to "reproduce, copy, make available to third parties … or otherwise interfere with the Platform Offers without authorization".
    - §7.1 says "unauthorized use on third-party websites without our prior consent … is not permitted".
    - The [imprint](https://www.hotukdeals.com/page/imprint) forbids reproduction "without the express consent of the author".
    - Posts belong to the users who write them, so reuse also needs their permission.
- **robots.txt.** [`robots.txt`](https://www.hotukdeals.com/robots.txt) allows `/` but disallows `/search`, `/graphql`, `/rest-api/`, `/visit/` and filter parameters. AI agents, including ClaudeBot and GPTBot, are blocked from everything except voucher index pages.
- **Official API or feed.** No public API. The old Pepper API docs URL redirects away, and partner deals go through a contact form. Deals RSS feeds work (for example `/rss/tag/ssd`), but no official page offers or licenses them. Only the magazine RSS is officially offered.
- **Access method.** Excluded.
- **Show publicly?** No.
- **Unclear.** Whether reading the deals RSS for private alerts, without republishing, is acceptable. The terms don't say.
- **Checked.** 2026-12-10.

## Gumtree

- **Terms on automated access.** The [terms of use](https://www.gumtree.com/termsofuse), effective 30 October 2025, say you must not "use any robot spider, scraper or other automated means to access Gumtree and collect content for any purpose without our express written permission". They also reserve text and data mining under Article 4(3) of EU Directive 2019/790.
- **robots.txt.** [`robots.txt`](https://www.gumtree.com/robots.txt) disallows `/search`, most query strings, `/ad/`, `/bff-api/*` and `/reply/`. Ad pages under `/p/` are allowed.
- **Official API or feed.** No API for reading listings. Seller integrations are for posting ads only.
- **Access method.** Excluded.
- **Show publicly?** No. Listings are user content and include personal data.
- **Checked.** 2026-12-10.
