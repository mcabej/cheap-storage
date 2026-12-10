<?php

use App\Enums\Condition;
use App\Enums\Technology;
use App\Models\Listing;
use App\Models\Source;
use App\Sources\ListingData;
use App\Sources\ListingRecorder;
use Illuminate\Support\Facades\DB;

function listingData(int $price, string $marketCode = 'uk'): ListingData
{
    return new ListingData(
        externalId: 'abc-1',
        marketCode: $marketCode,
        shop: 'scan.co.uk',
        title: 'Crucial MX500 1TB',
        brand: 'Crucial',
        technology: Technology::Ssd,
        condition: Condition::New,
        capacityGb: 1000,
        price: $price,
        url: 'https://www.scan.co.uk/products/crucial-mx500-1tb',
        raw: [],
    );
}

it('records a price history entry when a listing is new and each time its price changes', function () {
    $source = Source::factory()->create(['keeps_price_history' => true]);
    $recorder = app(ListingRecorder::class);

    $recorder->record($source, [listingData(5999)]);
    $recorder->record($source, [listingData(5999)]);
    $recorder->record($source, [listingData(5499)]);

    expect(Listing::query()->sole()->prices()->orderBy('id')->pluck('price')->all())->toBe([5999, 5499]);
});

it('skips a listing for a market that does not exist', function () {
    $source = Source::factory()->create();

    app(ListingRecorder::class)->record($source, [listingData(5999, marketCode: 'se')]);

    $this->assertDatabaseEmpty('listings');
});

it('keeps listing data out of the error when listings cannot be stored', function () {
    DB::statement("CREATE TRIGGER refuse_listings BEFORE INSERT ON listings BEGIN SELECT RAISE(ABORT, 'refused'); END");
    $source = Source::factory()->create(['slug' => 'scan']);

    expect(fn () => app(ListingRecorder::class)->record($source, [listingData(5999)]))
        ->toThrow(function (RuntimeException $exception): void {
            expect($exception->getMessage())->toContain('[scan]')->not->toContain('scan.co.uk/products')
                ->and($exception->getPrevious())->toBeNull();
        });
});
