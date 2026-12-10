# ADR-0004: Agents add dependencies without asking

- Status: Accepted
- Date: 2026-12-10

## Context

ADR-0001 told agents to stop and ask before they add a package, and made a human add every entry to `dependencies.allow.json`. On 2026-12-10 that rule stalled KB-14 twice. The listings page needed the shadcn `table` and `pagination` components, which import the `cn` package. The agent stopped to ask, the human opened the allowlist pull request through the agent, and the agent then stopped again over `radix-ui`, a package the registry `button` wanted and the page did not need. Joshua asked for the rule to go, so that agents stop asking about dependencies.

The `dependency-gate` check still reads the allowlist from the pull request's base commit, so a package and its allowlist entry cannot land in one pull request. ADR-0001 already says the two pull requests give ordering and visibility, not proof of a human, because agents push with Joshua's credentials.

## Decision

We will let agents add a package when a task needs it, without asking. The agent opens the allowlist entry as a pull request of its own, merges it once its checks pass, and then adds the package in the pull request that needs it. Every direct dependency still needs an allowlist entry that says what it is for, and `bin/check-deps` and the `dependency-gate` check stay as they are. Claude Code no longer asks before install commands and may edit `dependencies.allow.json`. It still may not edit `bin/check-deps`, `.npmrc`, `.claude/settings.json`, or the `dependency-gate` workflow.

This supersedes the part of ADR-0001 that makes agents stop and ask before they add a package. The rest of ADR-0001 stands.

## Consequences

A slice that needs a package no longer waits on a human. Each new dependency still shows up as its own small pull request with a reason, so it stays easy to see and to revert. Nothing stops an agent from adding a package Joshua would not have picked, so the stack rule in `AGENTS.md` and review of the allowlist pull requests carry that weight now.

## Alternatives considered

| Option                          | Why it lost                                                                                                                                       |
| ------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------- |
| Keep the human-only rule        | It stalled KB-14 twice, and Joshua asked for it to go.                                                                                            |
| Drop the allowlist and the gate | The allowlist records why each package is there, and the gate keeps `latest` and Git URLs out. Both cost nothing once agents can write the entry. |
