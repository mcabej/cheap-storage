<?php

namespace Database\Factories;

use App\Enums\Condition;
use App\Enums\Technology;
use App\Models\Listing;
use App\Models\Market;
use App\Models\Source;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Listing>
 */
class ListingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $capacityGb = fake()->randomElement([500, 1000, 2000, 4000, 8000, 12000]);
        $price = fake()->numberBetween(2000, 30000);

        return [
            'source_id' => Source::factory(),
            'market_id' => fn (): int => Market::query()->where('code', 'uk')->value('id') ?? Market::factory()->create()->id,
            'external_id' => (string) fake()->unique()->numberBetween(1, 99_999_999),
            'shop' => fake()->randomElement(['amazon.co.uk', 'ebay.co.uk']),
            'title' => fake()->words(6, true),
            'brand' => fake()->company(),
            'technology' => fake()->randomElement(Technology::cases()),
            'condition' => fake()->randomElement(Condition::cases()),
            'capacity_gb' => $capacityGb,
            'price' => $price,
            'price_per_tb' => Listing::pricePerTb($price, $capacityGb),
            'url' => fake()->url(),
            'raw' => [],
            'last_seen_at' => now(),
        ];
    }

    /**
     * Set the price and capacity together, so that price_per_tb stays consistent.
     */
    public function priced(int $price, int $capacityGb): static
    {
        return $this->state([
            'price' => $price,
            'capacity_gb' => $capacityGb,
            'price_per_tb' => Listing::pricePerTb($price, $capacityGb),
        ]);
    }
}
