#!/bin/sh
set -eu

ensure_sqlite_database() {
    if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
        database="${DB_DATABASE:-/app/database/database.sqlite}"
        mkdir -p "$(dirname "$database")"
        [ -f "$database" ] || touch "$database"
    fi
}

ensure_storage() {
    storage="${LARAVEL_STORAGE_PATH:-/app/storage}"
    mkdir -p \
        "$storage/app/private" \
        "$storage/app/public" \
        "$storage/framework/cache/data" \
        "$storage/framework/sessions" \
        "$storage/framework/views" \
        "$storage/logs"
}

# AppServiceProvider refuses every production HTTP request without a usable APP_URL, so a role that boots
# Laravel stops here, before it runs a migration, with the same guidance.
require_app_url() {
    url="$(printf '%s' "${APP_URL:-}" | tr '[:upper:]' '[:lower:]')"
    case "$url" in
        http://* | https://*) authority="${url#*://}" ;;
        *) authority="" ;;
    esac
    case "${authority%%/*}" in
        "" | localhost | localhost:* | 127.0.0.1 | 127.0.0.1:* | "[::1]" | "[::1]:"*)
            printf 'APP_URL is "%s". In production it must be the public address with its scheme, such as https://example.com. On Railway set APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}.\n' "${APP_URL:-}" >&2
            exit 1
            ;;
    esac
}

ssr_enabled() {
    case "$(printf '%s' "${INERTIA_SSR_ENABLED:-}" | tr '[:upper:]' '[:lower:]')" in
        1 | true | "(true)" | on | yes) return 0 ;;
        *) return 1 ;;
    esac
}

renderer_is_local() {
    authority="${INERTIA_SSR_URL:-}"
    authority="${authority#*://}"
    authority="${authority%%/*}"
    case "$authority" in
        "" | 127.0.0.1 | 127.0.0.1:* | localhost | localhost:* | "[::1]" | "[::1]:"* | 0.0.0.0 | 0.0.0.0:*) return 0 ;;
        *) return 1 ;;
    esac
}

# Restarts the command after any exit, including exit 0, and logs each restart. The first argument is the number
# of exits in 30 seconds after which it gives up and returns 1, so a crash loop fails the container instead of
# running on. With 0 it never gives up and the pause doubles from 1 to 30 seconds, resetting after a run of more
# than a minute. TERM and INT stop the child and exit 0.
supervise() {
    max_exits="$1"
    shift
    child=""
    exits=""
    pause=1
    trap 'kill -TERM "$child" 2>/dev/null || true; wait "$child" 2>/dev/null || true; exit 0' TERM INT

    while :; do
        started="$(date +%s)"
        "$@" &
        child=$!
        wait "$child" || true
        now="$(date +%s)"

        if [ "$max_exits" -gt 0 ]; then
            recent=""
            count=0
            for exit_at in $exits $now; do
                if [ $((now - exit_at)) -lt 30 ]; then
                    recent="$recent $exit_at"
                    count=$((count + 1))
                fi
            done
            exits="$recent"

            if [ "$count" -ge "$max_exits" ]; then
                echo "supervise: $1 exited $count times in 30 seconds, giving up." >&2
                return 1
            fi
        elif [ $((now - started)) -gt 60 ]; then
            pause=1
        fi

        echo "supervise: $1 exited, restarting in ${pause}s." >&2
        sleep "$pause"

        if [ "$max_exits" -eq 0 ]; then
            pause=$((pause * 2))
            if [ "$pause" -gt 30 ]; then
                pause=30
            fi
        fi
    done
}

ensure_sqlite_database
ensure_storage

if [ "$#" -gt 0 ]; then
    exec "$@"
fi

role="${CONTAINER_ROLE:-web}"

case "$role" in
    web)
        require_app_url
        php artisan storage:link --force

        if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
            php artisan migrate --force
        fi

        php artisan optimize

        if ssr_enabled && renderer_is_local; then
            supervise 0 node bootstrap/ssr/app.js &
        fi

        # A site address with only a port makes Caddy serve plain HTTP. The platform proxy terminates TLS.
        export SERVER_NAME="${SERVER_NAME:-:${PORT:-8080}}"
        exec frankenphp run --config /etc/frankenphp/Caddyfile --adapter caddyfile
        ;;
    worker)
        require_app_url
        supervise 5 php artisan queue:work --tries=3
        ;;
    scheduler)
        require_app_url
        exec php artisan schedule:work
        ;;
    ssr)
        supervise 5 node bootstrap/ssr/app.js
        ;;
    *)
        echo "Unknown CONTAINER_ROLE \"$role\". Valid roles: web, worker, scheduler, ssr." >&2
        exit 1
        ;;
esac
