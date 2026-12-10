<?php

namespace App\Sources;

final readonly class ListingPage
{
    /**
     * @param  list<ListingData>  $listings
     */
    public function __construct(
        public array $listings,
        public ?string $nextCursor,
    ) {}
}
