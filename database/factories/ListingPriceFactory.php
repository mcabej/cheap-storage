<?php

namespace Database\Factories;

use App\Models\Listing;
use App\Models\ListingPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ListingPrice>
 */
class ListingPriceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory(),
            'price' => fake()->numberBetween(2000, 30000),
            'recorded_at' => now(),
        ];
    }
}
