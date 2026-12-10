<?php

namespace App\Http\Controllers;

use App\Enums\Condition;
use App\Enums\Technology;
use App\Http\Requests\ListingIndexRequest;
use App\Models\Listing;
use App\Models\Source;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class ListingController extends Controller
{
    public const int PER_PAGE = 50;

    /**
     * Show the listings of every enabled Source, cheapest per terabyte first.
     */
    public function index(ListingIndexRequest $request): Response
    {
        /** @var array{technology?: string|null, condition?: string|null, source?: string|null, min_tb?: numeric-string|int|float|null, max_tb?: numeric-string|int|float|null} $filters */
        $filters = $request->validated();
        $minTb = $filters['min_tb'] ?? null;
        $maxTb = $filters['max_tb'] ?? null;

        $listings = Listing::query()
            ->with(['source:id,name', 'market:id,currency'])
            ->whereHas('source', fn (Builder $query) => $query->where('is_enabled', true))
            ->when($filters['technology'] ?? null, fn (Builder $query, string $technology) => $query->where('technology', $technology))
            ->when($filters['condition'] ?? null, fn (Builder $query, string $condition) => $query->where('condition', $condition))
            ->when($filters['source'] ?? null, fn (Builder $query, string $slug) => $query->whereHas('source', fn (Builder $source) => $source->where('slug', $slug)))
            ->when($minTb !== null, fn (Builder $query) => $query->where('capacity_gb', '>=', (float) $minTb * 1000))
            ->when($maxTb !== null, fn (Builder $query) => $query->where('capacity_gb', '<=', (float) $maxTb * 1000))
            ->orderBy('price_per_tb')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Listing $listing): array => [
                'id' => $listing->id,
                'title' => $listing->title,
                'brand' => $listing->brand,
                'technology' => $listing->technology->label(),
                'condition' => $listing->condition->label(),
                'capacity_gb' => $listing->capacity_gb,
                'price' => $listing->price,
                'price_per_tb' => $listing->price_per_tb,
                'currency' => $listing->market->currency,
                'shop' => $listing->shop,
                'source' => $listing->source->name,
                'url' => $listing->url,
            ]);

        return Inertia::render('listings/index', [
            'listings' => $listings,
            'filters' => [
                'technology' => $filters['technology'] ?? null,
                'condition' => $filters['condition'] ?? null,
                'source' => $filters['source'] ?? null,
                'min_tb' => isset($filters['min_tb']) ? (string) $filters['min_tb'] : null,
                'max_tb' => isset($filters['max_tb']) ? (string) $filters['max_tb'] : null,
            ],
            'technologies' => array_map(fn (Technology $technology): array => ['value' => $technology->value, 'label' => $technology->label()], Technology::cases()),
            'conditions' => array_map(fn (Condition $condition): array => ['value' => $condition->value, 'label' => $condition->label()], Condition::cases()),
            'sources' => Source::query()->enabled()->orderBy('name')->get(['slug', 'name'])
                ->map(fn (Source $source): array => ['value' => $source->slug, 'label' => $source->name])
                ->all(),
        ]);
    }
}
