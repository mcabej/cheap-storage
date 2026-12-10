<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        if (app()->isProduction()) {
            // Console commands such as composer install and the Docker build run before APP_URL exists, so only
            // HTTP requests refuse, and the /up healthcheck is what fails.
            $this->forceProductionUrl(strict: ! app()->runningInConsole());
        }

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Take the root and the scheme of every generated URL from APP_URL. Without a usable APP_URL, refuse when
     * strict and do nothing otherwise.
     */
    public function forceProductionUrl(bool $strict = true): void
    {
        $url = (string) config('app.url');
        // RFC 3986 makes the scheme and the host case-insensitive, and UrlGenerator only swaps a lowercase scheme.
        $root = (string) preg_replace_callback('~^[^:/]+://[^/]*~', fn (array $match): string => strtolower($match[0]), $url);
        $scheme = parse_url($root, PHP_URL_SCHEME);
        $host = parse_url($root, PHP_URL_HOST);

        if (! in_array($scheme, ['http', 'https'], true) || ! is_string($host) || in_array($host, ['localhost', '127.0.0.1', '[::1]'], true)) {
            if (! $strict) {
                return;
            }

            throw new RuntimeException("APP_URL is \"{$url}\". In production it must be the public address with its scheme, such as https://example.com. On Railway set APP_URL=https://\${{RAILWAY_PUBLIC_DOMAIN}}.");
        }

        URL::forceRootUrl($root);
        URL::forceScheme($scheme);
    }
}
