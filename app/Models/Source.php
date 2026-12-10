<?php

namespace App\Models;

use App\Sources\Pricepergig\PricepergigAdapter;
use App\Sources\SourceAdapter;
use Database\Factories\SourceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * A website or API that Cheap Storage takes listings from. docs/sources.md is the register that sets each
 * Source's limits, and the columns here carry the ones the code enforces.
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property bool $is_enabled
 * @property bool $is_private_only
 * @property int|null $retention_hours
 * @property bool $keeps_price_history
 * @property Carbon|null $refresh_started_at
 * @property Carbon|null $last_refreshed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['slug', 'name', 'is_enabled', 'is_private_only', 'retention_hours', 'keeps_price_history', 'refresh_started_at', 'last_refreshed_at'])]
class Source extends Model
{
    /** @use HasFactory<SourceFactory> */
    use HasFactory;

    /**
     * A refresh that started longer ago than this is treated as dead, so the next scheduled refresh can start.
     */
    public const int STALE_REFRESH_HOURS = 2;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'is_private_only' => 'boolean',
            'retention_hours' => 'integer',
            'keeps_price_history' => 'boolean',
            'refresh_started_at' => 'datetime',
            'last_refreshed_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Listing, $this>
     */
    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    /**
     * @param  Builder<Source>  $query
     */
    public function scopeEnabled(Builder $query): void
    {
        $query->where('is_enabled', true);
    }

    public function isRefreshing(): bool
    {
        return $this->refresh_started_at !== null
            && $this->refresh_started_at->isAfter(now()->subHours(self::STALE_REFRESH_HOURS));
    }

    public function adapter(): SourceAdapter
    {
        return match ($this->slug) {
            'pricepergig' => app(PricepergigAdapter::class),
            default => throw new LogicException("Source [{$this->slug}] has no adapter."),
        };
    }
}
