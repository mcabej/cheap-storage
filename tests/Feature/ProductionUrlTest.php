<?php

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

test('password reset links are built from APP_URL and not from the Host header', function () {
    Notification::fake();
    config(['app.url' => 'https://app.test']);
    (new AppServiceProvider(app()))->forceProductionUrl();
    $user = User::factory()->create();

    // The test client sets the request host from the URL, so the attacker's host goes in the URL and not in a Host header.
    $this->post('http://evil.test/forgot-password', ['email' => $user->email]);

    $resetUrl = null;
    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user, &$resetUrl) {
        $resetUrl = $notification->toMail($user)->actionUrl;

        return true;
    });

    expect($resetUrl)->toStartWith('https://app.test/');
});

test('production refuses an APP_URL without a scheme or with a loopback host', function (string $url) {
    config(['app.url' => $url]);

    expect(fn () => (new AppServiceProvider(app()))->forceProductionUrl(strict: true))
        ->toThrow(RuntimeException::class, 'APP_URL');
})->with(['http://localhost', 'http://127.0.0.1', 'http://[::1]', 'app.test', 'localhost']);

test('production accepts a public APP_URL with a port, a path, or uppercase letters and serves its lowercase root', function (string $url, string $root) {
    config(['app.url' => $url]);

    (new AppServiceProvider(app()))->forceProductionUrl(strict: true);

    expect(URL::to('/'))->toBe($root);
})->with([
    'port' => ['https://app.test:8443', 'https://app.test:8443'],
    'path' => ['https://app.test/base', 'https://app.test/base'],
    'uppercase' => ['HTTPS://APP.TEST', 'https://app.test'],
    'public IP' => ['http://203.0.113.5', 'http://203.0.113.5'],
]);

test('a console boot without a usable APP_URL neither throws nor forces the URL', function () {
    $root = URL::to('/');
    config(['app.url' => 'http://localhost']);

    (new AppServiceProvider(app()))->forceProductionUrl(strict: false);

    expect(URL::to('/'))->toBe($root);
    $this->get('http://other.test/dashboard')->assertRedirect('http://other.test/login');
});
