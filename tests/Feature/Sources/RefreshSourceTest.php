<?php

use App\Enums\Condition;
use App\Enums\Technology;
use App\Jobs\RefreshSource;
use App\Models\Listing;
use App\Models\Source;
use App\Sources\ListingRecorder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;

const PRICEPERGIG_DRIVES = 'api.pricepergig.com/drives*';

/**
 * One row as pricepergig's API returns it.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function pricepergigRow(int $id, array $overrides = []): array
{
    return [
        'id' => $id,
        'name' => "Seagate IronWolf 8TB NAS Hard Drive {$id}",
        'brand' => 'Seagate',
        'capacity' => '8TB',
        'capacity_gb' => 8000,
        'price' => 159.99,
        'price_per_tb' => 19.99875,
        'price_per_gb' => 0.01999875,
        'currency' => '£',
        'condition' => 'New',
        'technology' => 'HDD',
        'interface' => 'SATA',
        'form_factor' => 'Internal 3.5"',
        'marketplace' => 'amazon.co.uk',
        'url' => "https://www.amazon.co.uk/dp/B0{$id}?tag=ppguk01-21&linkCode=osi&th=1&psc=1",
        'last_updated' => '2026-12-10T11:49:55.830408+00:00',
        ...$overrides,
    ];
}

/**
 * @return list<array<string, mixed>>
 */
function pricepergigRows(int $firstId, int $count): array
{
    return array_map(fn (int $id): array => pricepergigRow($id), range($firstId, $firstId + $count - 1));
}

function pricepergig(): Source
{
    return Source::query()->where('slug', 'pricepergig')->firstOrFail();
}

it('fills the listings table from pricepergig on a fresh install', function () {
    Http::preventStrayRequests();
    Http::fake([PRICEPERGIG_DRIVES => Http::response([
        pricepergigRow(101),
        pricepergigRow(102, ['technology' => 'SSD', 'condition' => 'Refurbished', 'marketplace' => 'ebay.co.uk', 'currency' => 'GBP', 'capacity_gb' => 1600.0, 'price' => 421.93]),
        pricepergigRow(103, ['condition' => 'Open Box', 'marketplace' => 'ebay.co.uk', 'currency' => 'GBP']),
    ])]);
    $this->freezeSecond();

    $this->artisan('source:refresh')->assertSuccessful();

    expect(Listing::query()->count())->toBe(3)
        ->and(Listing::query()->where('external_id', '103')->value('condition'))->toBe(Condition::Used);

    $ssd = Listing::query()->where('external_id', '102')->sole();
    expect($ssd->technology)->toBe(Technology::Ssd)
        ->and($ssd->condition)->toBe(Condition::Refurbished)
        ->and($ssd->shop)->toBe('ebay.co.uk')
        ->and($ssd->market->code)->toBe('uk')
        ->and($ssd->capacity_gb)->toBe(1600)
        ->and($ssd->price)->toBe(42193)
        ->and($ssd->price_per_tb)->toBe(26371)
        ->and($ssd->last_seen_at->equalTo(now()))->toBeTrue()
        ->and($ssd->raw['id'])->toBe(102);

    expect(pricepergig()->last_refreshed_at?->equalTo(now()))->toBeTrue()
        ->and(pricepergig()->refresh_started_at)->toBeNull();
});

it('stores the pricepergig url unchanged', function () {
    Http::preventStrayRequests();
    $url = 'https://www.ebay.co.uk/itm/1234?mkcid=1&mkrid=710-53481-19255-0&campid=5339&customid=&toolid=10001';
    Http::fake([PRICEPERGIG_DRIVES => Http::response([pricepergigRow(101, ['url' => $url])])]);

    RefreshSource::dispatchSync(pricepergig());

    expect(Listing::query()->sole()->url)->toBe($url);
});

it('asks pricepergig for UK HDDs and SSDs, 50 rows at a time in id order', function () {
    Http::preventStrayRequests();
    Http::fake([PRICEPERGIG_DRIVES => Http::response([])]);

    RefreshSource::dispatchSync(pricepergig());

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.pricepergig.com/drives?'.http_build_query([
        'marketplace' => 'in.(amazon.co.uk,ebay.co.uk)',
        'technology' => 'in.(HDD,SSD)',
        'order' => 'id.asc',
        'limit' => 50,
    ], encoding_type: PHP_QUERY_RFC3986));
});

it('follows the last row id to the next page and waits between requests', function () {
    Http::preventStrayRequests();
    Http::fake([PRICEPERGIG_DRIVES => Http::sequence()
        ->push(pricepergigRows(1, 50))
        ->push(pricepergigRows(51, 3))]);
    Sleep::fake();

    RefreshSource::dispatchSync(pricepergig());

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request): bool => ($request->data()['id'] ?? null) === 'gt.50');
    Sleep::assertSleptTimes(1);
    Sleep::assertSequence([Sleep::for(2500)->milliseconds()]);
    expect(Listing::query()->count())->toBe(53);
});

it('queues the next job from where it stopped after its page budget', function () {
    Http::preventStrayRequests();
    $sequence = Http::sequence();
    foreach (range(0, RefreshSource::PAGES_PER_JOB - 1) as $page) {
        $sequence->push(pricepergigRows($page * 50 + 1, 50));
    }
    Http::fake([PRICEPERGIG_DRIVES => $sequence]);
    Sleep::fake();
    Queue::fake([RefreshSource::class]);

    (new RefreshSource(pricepergig()))->handle(app(ListingRecorder::class));

    $lastId = (string) (RefreshSource::PAGES_PER_JOB * 50);
    Queue::assertPushed(RefreshSource::class, fn (RefreshSource $job): bool => $job->cursor === $lastId && $job->source->is(pricepergig()));
    expect(pricepergig()->refresh_started_at)->not->toBeNull()
        ->and(pricepergig()->last_refreshed_at)->toBeNull();
});

it('skips rows that lack what a listing needs', function () {
    Http::preventStrayRequests();
    Http::fake([PRICEPERGIG_DRIVES => Http::response([
        pricepergigRow(1),
        pricepergigRow(2, ['capacity_gb' => null]),
        pricepergigRow(3, ['price' => 0]),
        pricepergigRow(4, ['condition' => 'For parts']),
        pricepergigRow(5, ['currency' => '€']),
        pricepergigRow(6, ['url' => '']),
        pricepergigRow(7, ['technology' => 'Tape Storage']),
    ])]);

    RefreshSource::dispatchSync(pricepergig());

    expect(Listing::query()->pluck('external_id')->all())->toBe(['1']);
});

it('updates a listing it has seen before instead of adding another', function () {
    Http::preventStrayRequests();
    Http::fake([PRICEPERGIG_DRIVES => Http::sequence()
        ->push([pricepergigRow(1)])
        ->push([pricepergigRow(1, ['price' => 149.99])])]);
    $this->freezeSecond();

    RefreshSource::dispatchSync(pricepergig());
    $this->travel(6)->hours();
    RefreshSource::dispatchSync(pricepergig());

    $listing = Listing::query()->sole();
    expect($listing->price)->toBe(14999)
        ->and($listing->last_seen_at->equalTo(now()))->toBeTrue();
});

it('never puts pricepergig listings into the price history', function () {
    Http::preventStrayRequests();
    Http::fake([PRICEPERGIG_DRIVES => Http::sequence()
        ->push([pricepergigRow(1)])
        ->push([pricepergigRow(1, ['price' => 149.99])])]);

    RefreshSource::dispatchSync(pricepergig());
    RefreshSource::dispatchSync(pricepergig());

    $this->assertDatabaseEmpty('listing_prices');
});

it('does nothing for a disabled source', function () {
    Http::preventStrayRequests();
    $source = pricepergig();
    $source->update(['is_enabled' => false, 'refresh_started_at' => now()]);

    RefreshSource::dispatchSync($source);

    Http::assertNothingSent();
    expect($source->fresh()?->refresh_started_at)->toBeNull();
});

it('lets the next refresh start after a refresh fails', function () {
    $source = pricepergig();
    $source->update(['refresh_started_at' => now()]);

    (new RefreshSource($source))->failed(new RuntimeException('pricepergig is down'));

    expect($source->fresh()?->refresh_started_at)->toBeNull();
});
