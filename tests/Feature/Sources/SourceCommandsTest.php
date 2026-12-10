<?php

use App\Jobs\RefreshSource;
use App\Models\Listing;
use App\Models\Source;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Queue;

it('queues one refresh for each enabled source', function () {
    Queue::fake([RefreshSource::class]);
    $other = Source::factory()->create();
    Source::factory()->disabled()->create();

    $this->artisan('source:refresh')->assertSuccessful();

    Queue::assertPushed(RefreshSource::class, 2);
    Queue::assertPushed(RefreshSource::class, fn (RefreshSource $job): bool => $job->source->is($other)
        && $job->cursor === null
        && $job->refreshId === $other->fresh()?->refresh_id);
    Queue::assertPushed(RefreshSource::class, fn (RefreshSource $job): bool => $job->source->slug === 'pricepergig');
});

it('does not queue a second refresh while one is running', function () {
    Queue::fake([RefreshSource::class]);
    Source::query()->update(['refresh_started_at' => now()->subMinutes(10)]);

    $this->artisan('source:refresh')->assertSuccessful();

    Queue::assertNotPushed(RefreshSource::class);
});

it('queues a refresh again once the running one has gone stale', function () {
    Queue::fake([RefreshSource::class]);
    Source::query()->update(['refresh_started_at' => now()->subHours(Source::STALE_REFRESH_HOURS)->subMinute()]);

    $this->artisan('source:refresh')->assertSuccessful();

    Queue::assertPushed(RefreshSource::class, 1);
});

it('refreshes only the source it is given', function () {
    Queue::fake([RefreshSource::class]);
    Source::factory()->create();

    $this->artisan('source:refresh pricepergig')->assertSuccessful();

    Queue::assertPushed(RefreshSource::class, fn (RefreshSource $job): bool => $job->source->slug === 'pricepergig');
    Queue::assertPushed(RefreshSource::class, 1);
});

it('fails for a source that does not exist or is off', function () {
    Queue::fake([RefreshSource::class]);
    Source::query()->where('slug', 'pricepergig')->update(['is_enabled' => false]);

    $this->artisan('source:refresh pricepergig')->assertFailed();

    Queue::assertNotPushed(RefreshSource::class);
});

it('switches pricepergig off and on', function () {
    $this->artisan('source:disable pricepergig')->assertSuccessful();
    expect(Source::query()->where('slug', 'pricepergig')->value('is_enabled'))->toBeFalsy();

    $this->artisan('source:enable pricepergig')->assertSuccessful();
    expect(Source::query()->where('slug', 'pricepergig')->value('is_enabled'))->toBeTruthy();
});

it('fails to switch a source that does not exist', function () {
    $this->artisan('source:disable nowhere')->assertFailed();
});

it('removes pricepergig listings not seen for 24 hours', function () {
    $pricepergig = Source::query()->where('slug', 'pricepergig')->sole();
    $this->freezeSecond();
    $stale = Listing::factory()->for($pricepergig)->create(['last_seen_at' => now()->subHours(24)]);
    $fresh = Listing::factory()->for($pricepergig)->create(['last_seen_at' => now()->subHours(23)]);

    $this->artisan('listings:prune')->assertSuccessful();

    $this->assertModelMissing($stale);
    $this->assertModelExists($fresh);
});

it('keeps listings of sources without a retention limit', function () {
    $listing = Listing::factory()->create(['last_seen_at' => now()->subDays(30)]);

    $this->artisan('listings:prune')->assertSuccessful();

    $this->assertModelExists($listing);
});

it('schedules the refresh, and the prune every minute', function () {
    $events = collect(app(Schedule::class)->events());
    $prune = $events->first(fn ($event): bool => str_ends_with((string) $event->command, 'listings:prune'));

    expect($events->contains(fn ($event): bool => str_ends_with((string) $event->command, 'source:refresh')))->toBeTrue()
        ->and($prune?->expression)->toBe('* * * * *');
});

it('marks pricepergig as private only, kept for 24 hours, with no price history', function () {
    $pricepergig = Source::query()->where('slug', 'pricepergig')->sole();

    expect($pricepergig->is_private_only)->toBeTrue()
        ->and($pricepergig->retention_hours)->toBe(24)
        ->and($pricepergig->keeps_price_history)->toBeFalse();
});
