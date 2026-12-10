<img src="assets/icon.svg" width="64" height="64" alt="">

# cheap-storage

Cheap Storage finds the best deals on hard drives, SSDs, and RAM, new and used. It starts with UK sources, then Germany, Austria, and Sweden. `docs/sources.md` records which sources it may use and how.

The app is built from [`mcabej/app-template`](https://github.com/mcabej/app-template), Joshua McCabe's starter kit for small Laravel products built with coding agents. It is the official Laravel React starter kit plus a fixed stack, agent rules, a dependency gate, and a Docker deploy.

`docs/adr/0001-stack.md` records why the stack is Laravel, Inertia, and React.

## Start a new project

Pick one of these three ways.

- Once the template is on Packagist, run `laravel new myapp --using=mcabej/app-template`.
- Create a GitHub repository from the template with `gh repo create myapp --template mcabej/app-template --private --clone`. This works only after **Template repository** is turned on in the settings of `mcabej/app-template` on GitHub.
- Clone the repository and drop its history:

    ```sh
    git clone https://github.com/mcabej/app-template.git myapp
    cd myapp
    rm -rf .git
    git init
    ```

## Rename the project

Replace the template's names before the first commit:

1. Set `APP_NAME` in `.env.example`, and in `.env` if it exists. It is the page title and the sender name on mail.
2. Set `COMPOSE_PROJECT_NAME` in the same files to a short name that no other product on your server uses. Docker Compose names the image, the containers, and the volume after it.
3. Set `name` and `description` in `composer.json`, for example `"name": "acme/myapp"`.
4. Set `name` in `package.json`. `package-lock.json` copies it on the next `npm install`.
5. Replace `@mcabej` in `.github/CODEOWNERS` with your GitHub username.
6. Change the title on the first line of `README.md`.

## Run it for the first time

```sh
composer setup
composer dev
```

`composer setup` installs the PHP and npm packages, creates `.env`, generates the app key, runs the migrations, and builds the assets. `composer dev` starts the PHP server, a queue listener, Pail for the logs, and the Vite dev server. The app runs at `http://localhost:8000`.

## Switch features with environment variables

Each product sets these in `.env`. None of them needs a code change.

| Feature               | Variable              | Values                                                                                                                    |
| --------------------- | --------------------- | ------------------------------------------------------------------------------------------------------------------------- |
| Server-side rendering | `INERTIA_SSR_ENABLED` | `false` (default) for apps behind a login. `true` for pages that need SEO.                                                |
| Database              | `DB_CONNECTION`       | `sqlite` (default). `pgsql` with `DB_URL`, or with `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`. |
| Mail                  | `MAIL_MAILER`         | `log` (default). `resend` with `RESEND_API_KEY`.                                                                          |

## Pass the quality gate

`composer ci:check` is the definition of done. It runs these checks in order and stops at the first failure:

1. `bin/check-deps` fails when a direct dependency in `composer.json` or `package.json` is missing from `dependencies.allow.json` or has a version that is not a plain version constraint, such as `latest` or a Git URL.
2. `npm run check` runs the `vp` formatter and linter.
3. `npm run types:check` runs the TypeScript compiler.
4. `composer test` runs Pint, Larastan at level 7, and Pest.

Run `composer setup` before the first `composer ci:check`. The TypeScript check needs the route types that the Vite build generates.

A human decides every dependency. Three layers back that rule.

1. The `dependency-gate` check in `.github/workflows/dependency-gate.yml`. It runs the gate and allowlist from the pull request's base commit against the pull request's manifests. Nothing in the repository can be edited by a pull request to change that. A pull request that adds a package and allowlists it in the same change fails, because the base commit's allowlist does not have the entry yet. So a new dependency takes two pull requests. The allowlist entry merges first, on its own. Then the pull request that adds the package passes. A change to `bin/check-deps` lands the same way, before any pull request that relies on it. The two pull requests give ordering and visibility, not proof of a human. Agents push with your admin credentials, and GitHub cannot tell you from an agent, so an agent could merge both. A true human gate needs a separate identity for agents, which is a bot account or a fine-grained token without admin or bypass rights, plus branch protection on `main` that requires the `dependency-gate` check and a code owner review with no bypass actors. A private repository gets branch protection with GitHub Pro. Without it, a direct push to `main` or `gh pr merge` on a red check bypasses the gate.
2. The Claude Code rules in `.claude/settings.json`. They deny edits to `dependencies.allow.json`, `bin/check-deps`, `.npmrc`, `dependency-gate.yml`, and the settings file itself, and they make Claude Code ask before the common install commands, such as `composer require`, `npm install`, `npx`, `pnpm`, `yarn`, and `bun`. This layer is a speed bump. The ask list covers the common commands and not every alias, and only Claude Code reads the file. Codex and OpenCode get the prose in `AGENTS.md` and nothing else.
3. `.github/CODEOWNERS`. It requests your review on the allowlist, the manifests, the workflows, and the Docker files. This layer is a speed bump too. GitHub does not request a review from the author of a pull request, and an agent that pushes with your credentials is you. The file blocks a merge only when branch protection requires code owner review, so only a reviewed merge honours it.

`.github/workflows/docker.yml` builds the Docker image, checks that the `web` container exits before it runs anything when `APP_URL` has no scheme, checks that the `web` container renders on the server and builds URLs from `APP_URL`, checks that the `ssr` role starts its renderer a second time after a shutdown and stops cleanly, and starts the Compose stack to check that the database and public storage live on the volume and that `queue:work` and `schedule:work` run in the `worker` and `scheduler` containers.

## Deploy

The `Dockerfile` builds one FrankenPHP image, and `CONTAINER_ROLE` makes each container a `web`, `worker`, `scheduler`, or `ssr` process. `docs/deploy.md` covers Railway, a VPS with Docker Compose, the choice between SQLite and Postgres, and upgrades for later.

## Work with coding agents

`AGENTS.md` is the contract for every agent. `CLAUDE.md` imports it for Claude Code. The Laravel Boost MCP server is already configured for Claude Code in `.mcp.json`, for Codex in `.codex/config.toml`, and for OpenCode in `opencode.json`. Boost skills live in `.claude/skills` and `.agents/skills`.

Agents read `CONTEXT.md` for the domain words, `LEARNINGS.md` for past mistakes, and `docs/adr/` for decisions. They write back to the same three places.

## Keep the kit current

```sh
composer update
npm update
php artisan boost:update
```

`composer update` also runs `php artisan boost:update`. Boost rewrites only the block between the `<laravel-boost-guidelines>` tags in `AGENTS.md`. `boost.json` turns Laravel Cloud off. `config/boost.php` points the guidelines at `AGENTS.md` so that Boost never writes into `CLAUDE.md`, leaves out the `deployments` guideline, excludes the `infer-conventions` skill, and disables the `.ai/rules` project rules. Run `composer ci:check` after every update.
