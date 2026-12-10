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
