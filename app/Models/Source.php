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
use Illuminate\Support\Str;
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
 * @property string|null $refresh_id
 * @property Carbon|null $last_refreshed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['slug', 'name', 'is_enabled', 'is_private_only', 'retention_hours', 'keeps_price_history', 'refresh_started_at', 'refresh_id', 'last_refreshed_at'])]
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

    /**
     * Start a Refresh unless one is already running, and return the id that every job of the Refresh carries. A
     * single conditional update claims the Source, so two callers can never both start one. A Refresh that started
     * more than STALE_REFRESH_HOURS ago counts as dead and can be taken over.
     */
    public function claimRefresh(): ?string
    {
        $refreshId = (string) Str::uuid();

        $claimed = static::query()
            ->whereKey($this->id)
            ->where(fn (Builder $query) => $query
                ->whereNull('refresh_started_at')
                ->orWhere('refresh_started_at', '<=', now()->subHours(self::STALE_REFRESH_HOURS)))
            ->update(['refresh_id' => $refreshId, 'refresh_started_at' => now()]);

        if ($claimed === 0) {
            return null;
        }

        $this->refresh();

        return $refreshId;
    }

    /**
     * End the Refresh with this id, if it is still the running one, so the next Refresh can start.
     */
    public function endRefresh(string $refreshId, bool $completed): void
    {
        static::query()
            ->whereKey($this->id)
            ->where('refresh_id', $refreshId)
            ->update([
                'refresh_id' => null,
                'refresh_started_at' => null,
                ...($completed ? ['last_refreshed_at' => now()] : []),
            ]);
    }

    public function adapter(): SourceAdapter
    {
        return match ($this->slug) {
            'pricepergig' => app(PricepergigAdapter::class),
            default => throw new LogicException("Source [{$this->slug}] has no adapter."),
        };
    }
}
