<?php

namespace App\Sources;

use App\Models\Listing;
use App\Models\Market;
use App\Models\Source;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Stores the listings a Source reported, marks them as seen now, and records a price history entry when the
 * Source keeps price history and the price is new or changed.
 */
class ListingRecorder
{
    /**
     * @param  list<ListingData>  $listings
     *
     * @throws RuntimeException when the listings cannot be stored. Its message names only the Source and the
     *                          SQLSTATE, because a query exception carries the row's values, and a failed job keeps
     *                          its exception in failed_jobs beyond the Source's retention.
     */
    public function record(Source $source, array $listings): void
    {
        try {
            $this->store($source, $listings);
        } catch (QueryException $exception) {
            throw new RuntimeException("Could not store listings from Source [{$source->slug}] (SQLSTATE {$exception->getCode()}).");
        }
    }

    /**
     * @param  list<ListingData>  $listings
     */
    private function store(Source $source, array $listings): void
    {
        $marketIds = Market::query()->pluck('id', 'code');

        DB::transaction(function () use ($source, $listings, $marketIds): void {
            foreach ($listings as $data) {
                $marketId = $marketIds->get($data->marketCode);

                if ($marketId === null) {
                    continue;
                }

                $listing = Listing::query()->firstOrNew([
                    'source_id' => $source->id,
                    'external_id' => $data->externalId,
                ]);

                $priceChanged = ! $listing->exists || $listing->price !== $data->price;

                $listing->fill([
                    'market_id' => $marketId,
                    'shop' => $data->shop,
                    'title' => $data->title,
                    'brand' => $data->brand,
                    'technology' => $data->technology,
                    'condition' => $data->condition,
                    'capacity_gb' => $data->capacityGb,
                    'price' => $data->price,
                    'price_per_tb' => Listing::pricePerTb($data->price, $data->capacityGb),
                    'url' => $data->url,
                    'raw' => $data->raw,
                    'last_seen_at' => now(),
                ])->save();

                if ($priceChanged && $source->keeps_price_history) {
                    $listing->prices()->create([
                        'price' => $data->price,
                        'recorded_at' => now(),
                    ]);
                }
            }
        });
    }
}
