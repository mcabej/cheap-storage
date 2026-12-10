# ADR-0001: Laravel with Inertia and React is the stack

- Status: Accepted. ADR-0004 supersedes the rule that agents stop and ask before they add a package.
- Date: 2026-10-18

## Context

Joshua McCabe builds many small products alone. Coding agents do most of the work, and they get free rein in each repository. Two problems kept coming back.

The first problem is hosting cost. Railway bills by memory, so a product with no visitors still costs whatever its idle process holds. Joshua measured three services on the Railway account Joshua uses on 2026-10-18. Each number is the average memory over the previous 7 days at near-zero traffic.

| Service                   | Runtime                                             | Average memory |
| ------------------------- | --------------------------------------------------- | -------------- |
| `aytizon-hotels`          | Next.js standalone, `node --max-old-space-size=192` | 254 MB         |
| `sales-training` frontend | Vite React build served by nginx                    | 39 MB          |
| `sales-training` backend  | PHP 8.2 on Apache                                   | 38 MB          |

The Next.js service peaked at 355 MB in the same window. It idles at more than six times the memory of either other service. A Go server would probably idle lower than the PHP service. That is an inference from how Go programs use memory, not a measurement, because no Go service ran on the account.

The second problem is drift. Agents add dependencies and switch to stacks Joshua dislikes. One past project ended with four packages pinned to `latest` and an import that only works on Vercel. Another ended with nodemailer, Resend, Twilio, and Pusher all installed.

Joshua set these requirements:

- Hosting stays cheap when a product has no traffic.
- Some products need SEO, such as a hotel booking site. Others sit behind a login and do not.
- Every UI uses shadcn/ui.
- The same code runs on SQLite or Postgres.
- Choices are the idiomatic, widely used ones, not a stack assembled by hand.

## Decision

We will start every product from this template. It uses Laravel 13, Inertia v3, React 19 with TypeScript, shadcn/ui, Tailwind CSS v4, and Fortify for auth. Pest, Pint, and Larastan check the code. The app ships as one Docker image that runs FrankenPHP.

Laravel won because it meets every requirement at once:

- PHP holds no long-running Node process. The PHP service in the table idled at 38 MB. FrankenPHP is a different server from Apache, so its idle memory on Railway is not yet measured.
- SEO is one environment variable. `INERTIA_SSR_ENABLED=true` starts the Inertia SSR renderer. With it off, the app is a client-rendered SPA.
- The official React starter kit ships shadcn/ui components unchanged, not a port.
- The framework includes auth, queues, mail, scheduling, and an ORM. Fortify adds two-factor auth, passkeys, and email verification. Laravel Cashier covers billing when a product needs it.
- Eloquent runs on SQLite and Postgres, and `DB_CONNECTION` picks one.
- In Joshua's experience, agents make fewer mistakes in Laravel than in the alternatives below. Laravel Boost also gives agents version-matched docs and guidelines through MCP.

Four mechanisms answer the drift problem, and they are not equal. `AGENTS.md` states the stack and tells agents to stop and ask before they add a package. `bin/check-deps` fails `composer ci:check` when a direct dependency is missing from `dependencies.allow.json` or its version is not a plain version constraint. An agent with free rein can edit the allowlist in the same change, so the `dependency-gate` check in `.github/workflows/dependency-gate.yml` runs the gate and allowlist from the pull request's base commit against the pull request's manifests, and nothing in the repository can be edited by a pull request to change that. A new dependency therefore takes two pull requests, and the allowlist entry lands first in its own pull request. A change to `bin/check-deps` also lands before any pull request that relies on it. The two pull requests give ordering and visibility, not proof of a human. Agents push with Joshua's admin credentials, and GitHub cannot tell Joshua from an agent, so an agent could merge both. A true human gate needs a separate identity for agents, which is a bot account or a fine-grained token without admin or bypass rights, plus branch protection that requires the `dependency-gate` check and a code owner review with no bypass actors. A private repository gets branch protection with GitHub Pro. Without it, a direct push to `main` or `gh pr merge` on a red check bypasses the gate. Claude Code permission rules in `.claude/settings.json` deny edits to the allowlist and ask before package installs. Only Claude Code honours them, and Codex and OpenCode see prose alone, so they are a speed bump. `.github/CODEOWNERS` requests Joshua's review on the allowlist, the manifests, and the workflows. GitHub does not request review from the pull request's author, and agents push with Joshua's credentials, so it is a speed bump that only a reviewed merge honours.

## Consequences

The team accepts these costs:

- PHP's request model. Each request boots the framework and shares no memory with the next request. WebSockets and other long-lived connections need a separate service. Octane worker mode is a later upgrade, listed in `docs/deploy.md`.
- One Node process when SSR is on. The `web` container runs `node bootstrap/ssr/app.js` next to FrankenPHP, and memory grows by the size of that process. Products without SEO needs keep SSR off and run no Node process.
- No Vercel. Products deploy as a container to Railway or a VPS. Vercel-specific APIs and imports are not allowed.
- Two languages. The backend is PHP and the frontend is TypeScript. Wayfinder generates typed route functions so that calls across the boundary stay typed.
- A fixed stack. A different framework, ORM, auth library, UI kit, state library, HTTP client, or CSS approach needs a new ADR that supersedes this one.

## Alternatives considered

| Option                                  | Why it lost                                                                                                                                   |
| --------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------- |
| Next.js                                 | Measured at 254 MB average idle memory against 38 MB for PHP. Past projects drifted into Vercel-specific code.                                |
| Go with a React SPA and OpenAPI codegen | Go has no framework in the Laravel sense. Auth, billing, mail, and queues would all be assembled by hand.                                     |
| SvelteKit                               | A static SvelteKit build costs the same to host as a static React build. shadcn-svelte is a community port. Agents are less reliable with it. |
| Symfony with Inertia                    | Joshua knows Symfony, but its Inertia bundle is community-maintained and there is no official starter kit.                                    |
| Django with Inertia                     | The same gap as Symfony. The Inertia adapter is community-maintained and there is no official starter kit.                                    |
| Rails                                   | Rails holds more memory per process than PHP's request model. This is an inference, not measured on the account.                              |
