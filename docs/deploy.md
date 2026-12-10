# Deploy

The app ships as one Docker image. The `Dockerfile` builds it on FrankenPHP with PHP 8.6, which serves plain HTTP on `PORT` (default `8080`). The platform proxy or a reverse proxy in front of the container terminates TLS.

## How the image runs

`CONTAINER_ROLE` picks what a container does. Every role uses the same image.

| `CONTAINER_ROLE` | What the container runs                                                                                                                                                                                                                |
| ---------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `web` (default)  | `php artisan storage:link --force`, then `php artisan migrate --force` when `RUN_MIGRATIONS` is `true` (the default), then `php artisan optimize`, then the supervised SSR renderer when `INERTIA_SSR_ENABLED` is on, then FrankenPHP. |
| `worker`         | `php artisan queue:work --tries=3` under the supervisor, so the worker comes back after `queue:restart` or a lost database connection.                                                                                                 |
| `scheduler`      | `php artisan schedule:work`                                                                                                                                                                                                            |
| `ssr`            | The supervised SSR renderer in the foreground, for a deployment that runs it as its own service.                                                                                                                                       |

The supervisor in `docker/entrypoint.sh` restarts its command after any exit, including exit 0, and logs each restart to stderr. In the `worker` and `ssr` containers it restarts a second later and gives up after 5 exits in 30 seconds, so a crash loop ends with exit 1 instead of running on. In the `web` container it supervises the renderer next to FrankenPHP and never gives up. The pause between restarts doubles from 1 second to 30 and resets after a run of more than a minute, so a dead renderer shows in the platform logs while the site stays up with client-rendered pages. On `TERM` the supervisor stops its command, waits for it, and exits 0, so a platform stop is not a crash. When the `web` container stops, FrankenPHP exits first and the renderer receives `KILL` when the container's process namespace goes away, which is harmless because the renderer holds no state. `INERTIA_SSR_ENABLED` is on when it is `1`, `true`, `(true)`, `on`, or `yes` in any case, which is the set that Laravel's `env()` and `filter_var` in `config/inertia.php` accept.

Arguments after the image name run as a one-off command instead of a role, for example `docker compose run --rm web php artisan tinker`.

Every deployment needs these variables:

- `APP_KEY`. Generate one with `php artisan key:generate --show`.
- `APP_ENV=production` and `APP_DEBUG=false`.
- `APP_URL`, set to the public address with its scheme, such as `https://example.com`. The root and the scheme of every generated URL come from it. `APP_URL` is unusable when it is missing, has no `http` or `https` scheme, or has `localhost`, `127.0.0.1`, or `[::1]` as its host. With an unusable `APP_URL`, the `web`, `worker`, and `scheduler` containers exit with status 1 before they run anything, and an HTTP request in production fails with a 500, so `/up` fails.
- `APP_NAME`, set to the product name. Laravel reads it at runtime for the page title and the mail sender. The `Dockerfile` declares it as a build argument and Vite bakes it into the assets, so the image build needs it too.

The image logs to stderr, where the platform collects the logs. Leave `LOG_CHANNEL` unset.

When `DB_CONNECTION=sqlite`, the entrypoint creates the database file at `DB_DATABASE` if it is missing. `LARAVEL_STORAGE_PATH` moves `storage/` to a volume so that uploaded files survive a redeploy. The entrypoint creates the directories Laravel expects under it. The `web` role links `public/storage` to the volume on every start, so the `public` disk serves files from the volume.

## Choose SQLite or Postgres

SQLite needs no database service. The database is one file on a volume, and every process that writes to it must see that volume.

PDO already waits up to 60 seconds for a locked SQLite database. The `database is locked` errors that several writers cause come from deferred transactions. A deferred transaction starts as a reader. When it later writes and another connection has written in the meantime, SQLite refuses the upgrade at once and skips the wait. The template sets `transaction_mode` to `IMMEDIATE`, so every transaction takes the write lock at `BEGIN` and a second writer waits instead of failing. It also sets `journal_mode` to `wal`, so readers do not block the writer. Laravel applies `transaction_mode` only on PHP 8.4 and later, which the image runs. `DB_TRANSACTION_MODE` and `DB_JOURNAL_MODE` override the two settings.

Postgres costs one more service. Any number of containers can use it.

Start on SQLite when the product runs as a single service. Move to Postgres when you need a separate worker or scheduler on a platform where volumes are not shared.

## Keep uploaded files

The database choice does not decide where uploads live. Laravel stores them on the `local` or `public` disk under `LARAVEL_STORAGE_PATH`, which needs a volume on either database.

Railway attaches a volume to one service. With Postgres and several services, a worker cannot read a file that the `web` service stored. Store uploads in an S3-compatible bucket instead, with `FILESYSTEM_DISK=s3` and the `AWS_*` variables that `.env.example` lists. Laravel's `s3` driver needs the `league/flysystem-aws-s3-v3` package, which a human adds to `dependencies.allow.json` first.

## Back up the data

The template backs up nothing. On Railway, open the **Backups** tab of the service that holds the data and set a schedule. That is the Postgres service with Postgres, and the `web` service with SQLite.

On a VPS, back up the `app-data` volume yourself. SQLite runs in WAL mode here, so a copy of the volume taken while the stack runs can miss committed transactions that still sit in the `-wal` file, and the copied database can be inconsistent. Take the copy in one of two ways.

- Stop the stack with `docker compose stop`, copy the volume, and start it again. Nothing writes while the copy runs.
- Let SQLite write a consistent snapshot while the stack runs. `VACUUM INTO` reads the database and the `-wal` file inside one read transaction, so the snapshot holds every committed transaction and nothing else. The image has no `sqlite3` binary, so run the statement through PDO:

    ```sh
    docker compose exec -T web rm -f /app-data/backup.sqlite \
      && docker compose exec -T web php -r '$db = new PDO("sqlite:/app-data/database.sqlite"); $db->exec("VACUUM INTO " . $db->quote("/app-data/backup.sqlite"));' \
      && docker compose cp web:/app-data/backup.sqlite "./backup-$(date +%F).sqlite"
    ```

    `VACUUM INTO` refuses to overwrite an existing file, so the first command removes the snapshot that the previous run left behind. The three commands are chained with `&&`, so a failed snapshot never lets the copy publish the previous run's file under today's name. `-T` keeps `docker compose exec` from asking for a terminal, which matters in cron. Uploaded files live under `/app-data/storage`, so copy that directory as well.

## Deploy to Railway

Railway attaches each volume to one service. With SQLite, run only the `web` service. With Postgres, add the `worker` and `scheduler` services.

1. Create a project and deploy this repository from GitHub. Railway detects the `Dockerfile` and builds it.
2. On the service, set `APP_KEY`, `APP_NAME`, `APP_ENV=production`, `APP_DEBUG=false`, and `APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}`. Railway passes service variables to the build as build arguments, and the `Dockerfile` declares `APP_NAME` as one, so the build bakes it into the page title. Railway sets `PORT`, and the image listens on it.
3. Under **Networking**, generate a domain. Railway fills `RAILWAY_PUBLIC_DOMAIN` with it, so `APP_URL` follows. Until `APP_URL` has a scheme and a public host, the container exits before it runs anything, and a request in production fails with a 500.
4. Under **Settings**, set the healthcheck path to `/up`. Railway then waits for migrations to finish before it switches traffic.
5. Choose a database.
    - For SQLite, attach a volume to the service at `/app-data`. Set `DB_DATABASE=/app-data/database.sqlite` and `LARAVEL_STORAGE_PATH=/app-data/storage`. Set `QUEUE_CONNECTION=sync` so that queued jobs run inside the request, because no worker can reach the volume. Scheduled tasks do not run in this setup.
    - For Postgres, add a Postgres database to the project. Set `DB_CONNECTION=pgsql` and `DB_URL=${{Postgres.DATABASE_URL}}`.
6. With Postgres, create two more services from the same repository. Give them the same variables, set `CONTAINER_ROLE=worker` on one and `CONTAINER_ROLE=scheduler` on the other, and give neither a domain. Railway shared variables keep the three services in sync.
7. For a product that needs SEO, set `INERTIA_SSR_ENABLED=true` on the `web` service.
8. Leave the restart policy at its default, **On Failure**. The entrypoint restarts the worker and the renderer itself. When the worker exits 5 times in 30 seconds, the entrypoint gives up and the container exits 1, which **On Failure** restarts.

A queue worker exits 0 when it loses its database connection or when someone runs `php artisan queue:restart`. Railway would leave an exit 0 alone, which is why the entrypoint supervises the worker. The template ships no `railway.json`, because Railway reads that file only for services created before Config as Code was deprecated, and it stops reading it on 2026-12-01.

Railway never runs two deployments of a service that has a volume. It stops the old container before it starts the new one, so every redeploy of that service has a short downtime, even with a healthcheck.

## Deploy to a VPS with Docker Compose

`compose.yaml` runs `web`, `worker`, and `scheduler` from one image, which Compose builds once. All three mount the `app-data` volume at `/app-data`, so SQLite works across them on one host. The containers log to stderr, so `docker compose logs` shows the app logs.

1. Install Docker and the Compose plugin on the server, then clone the repository.
2. Copy `.env.example` to `.env`. Set `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, and `APP_NAME`. Compose passes `APP_NAME` to the build.
3. In `.env`, set `COMPOSE_PROJECT_NAME` to a name that no other product on the host uses. Compose names the image, the containers, and the volume after it. If port `8080` is taken, set `APP_PORT` to a free port.
4. Run `docker compose up -d --build`.
5. Put a reverse proxy in front of `127.0.0.1:8080`, or the `APP_PORT` you chose. With Caddy on the host, this Caddyfile gets a certificate and forwards traffic:

    ```caddyfile
    example.com {
    	reverse_proxy 127.0.0.1:8080
    }
    ```

    If the host already has a load balancer or proxy, point it at that port instead.

6. To update, run `git pull` and then `docker compose up -d --build`. The `web` container runs migrations and `php artisan storage:link --force` when it starts.

`compose.yaml` binds the web port to `127.0.0.1` on purpose. `bootstrap/app.php` trusts `X-Forwarded-For` and `X-Forwarded-Proto` from any connecting address, so the port must not be reachable from the internet directly. The app ignores `X-Forwarded-Host`, so the proxy must pass the original `Host` header. Caddy does this by default. With nginx, add these lines to the `location` block that proxies to the app:

```nginx
proxy_set_header Host $host;
proxy_set_header X-Forwarded-Proto $scheme;
proxy_set_header X-Forwarded-For $remote_addr;
```

In production the root and the scheme of every generated URL, such as a password reset link or an asset URL, come from `APP_URL` and not from the `Host` header or `X-Forwarded-Proto`. A catch-all nginx should still have a `default_server` block that returns 444, so a request for an unknown host never reaches the app:

```nginx
server {
    listen 80 default_server;
    listen 443 ssl default_server;
    ssl_reject_handshake on;
    return 444;
}
```

`ssl_reject_handshake` needs nginx 1.19.4 or later. On an older nginx, keep `return 444;` on port 80 and give the 443 block a self-signed certificate instead.

To use Postgres, uncomment the `postgres` service and its volume in `compose.yaml`, then set the `DB_*` variables in `.env` as the comment there describes.

## Turn on server-side rendering

Set `INERTIA_SSR_ENABLED=true` on the `web` service. The image always contains the SSR bundle and the `node` binary, so no rebuild is needed. The `web` role then runs `node bootstrap/ssr/app.js` under the supervisor next to FrankenPHP, which adds one Node process to the container. If the renderer crashes or exits, the supervisor restarts it with the backoff that the section on how the image runs describes and never stops FrankenPHP. The site stays up with client-rendered pages, and the restart lines in the platform logs show that the renderer is down.

To run the renderer as its own service, start a container with `CONTAINER_ROLE=ssr`, which runs the same supervisor in the foreground. On the `web` service, set `INERTIA_SSR_URL` to the renderer's address on port `13714`. The `web` role starts a local renderer only when `INERTIA_SSR_URL` is unset or points at `127.0.0.1`, `localhost`, `[::1]`, or `0.0.0.0`.

## Later upgrades

None of these ship in the template. Each one is a decision for a product that has outgrown the defaults.

- Octane with FrankenPHP worker mode keeps the app booted between requests. Requests get faster, but state can leak between requests and the process holds more memory. A human adds `laravel/octane` to `dependencies.allow.json` first.
- Litestream streams the SQLite file to S3-compatible storage, which gives backups and point-in-time restore for SQLite.
- Redis can take over the cache, the queue, and sessions when the database becomes the bottleneck. Add `redis` to `install-php-extensions` in the `Dockerfile`, then set `CACHE_STORE`, `QUEUE_CONNECTION`, and `SESSION_DRIVER` to `redis`.
- The image runs as root, because platform volumes such as Railway's mount as root. Switch to a non-root user once every volume is writable by that user.
