<?php

namespace App\Sources;

use App\Enums\Condition;
use App\Enums\Technology;

/**
 * A listing as an adapter read it from its Source, before it is stored. The price is in minor units of the
 * Market's currency.
 */
final readonly class ListingData
{
    /**
     * @param  array<string, mixed>  $raw  The Source's own record, stored unchanged so later cleaning can re-run.
     */
    public function __construct(
        public string $externalId,
        public string $marketCode,
        public string $shop,
        public string $title,
        public ?string $brand,
        public Technology $technology,
        public Condition $condition,
        public int $capacityGb,
        public int $price,
        public string $url,
        public array $raw,
    ) {}
}
