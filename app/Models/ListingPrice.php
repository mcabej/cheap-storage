<?php

namespace App\Models;

use Database\Factories\ListingPriceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One entry in a Listing's price history, recorded when the price changes.
 *
 * @property int $id
 * @property int $listing_id
 * @property int $price
 * @property Carbon $recorded_at
 * @property-read Listing $listing
 */
#[Fillable(['listing_id', 'price', 'recorded_at'])]
class ListingPrice extends Model
{
    /** @use HasFactory<ListingPriceFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Listing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }
}
