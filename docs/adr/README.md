# Architecture decision records

An architecture decision record (ADR) is a short document about one decision. It records what was decided, the context that forced the decision, and what the decision costs.

ADRs are append-only. To change a decision, write a new ADR and set the status of the old one to `Superseded by ADR-NNNN`.

## When to write an ADR

Write an ADR when a decision does one of these things:

- It is hard to reverse, such as the choice of a database, a framework, a hosting platform, or a data model.
- It changes how many parts of the code work, such as an auth flow, a queue, or a caching strategy.
- It rejects an option that a future reader would reach for.

Do not write an ADR for a choice that one pull request can undo.

## Numbering

Each ADR is a file in this directory named `NNNN-short-title.md`. `NNNN` is the next unused four-digit number. To start a new ADR, copy `0000-template.md`.
