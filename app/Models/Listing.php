<?php

namespace App\Models;

use App\Enums\Condition;
use App\Enums\Technology;
use Database\Factories\ListingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One offer for one drive at one Shop, as a Source reported it. Prices are in the Market's currency, in minor units.
 *
 * @property int $id
 * @property int $source_id
 * @property int $market_id
 * @property string $external_id
 * @property string $shop
 * @property string $title
 * @property string|null $brand
 * @property Technology $technology
 * @property Condition $condition
 * @property int $capacity_gb
 * @property int $price
 * @property int $price_per_tb
 * @property string $url
 * @property array<string, mixed> $raw
 * @property Carbon $last_seen_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Source $source
 * @property-read Market $market
 */
#[Fillable(['source_id', 'market_id', 'external_id', 'shop', 'title', 'brand', 'technology', 'condition', 'capacity_gb', 'price', 'price_per_tb', 'url', 'raw', 'last_seen_at'])]
class Listing extends Model
{
    /** @use HasFactory<ListingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'technology' => Technology::class,
            'condition' => Condition::class,
            'capacity_gb' => 'integer',
            'price' => 'integer',
            'price_per_tb' => 'integer',
            'raw' => 'array',
            'last_seen_at' => 'datetime',
        ];
    }

    /**
     * The price of one terabyte, in minor units, rounded to the nearest unit.
     */
    public static function pricePerTb(int $price, int $capacityGb): int
    {
        return (int) round($price * 1000 / $capacityGb);
    }

    /**
     * @return BelongsTo<Source, $this>
     */
    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    /**
     * @return BelongsTo<Market, $this>
     */
    public function market(): BelongsTo
    {
        return $this->belongsTo(Market::class);
    }

    /**
     * @return HasMany<ListingPrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(ListingPrice::class);
    }
}
