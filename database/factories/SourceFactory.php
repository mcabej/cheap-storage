<?php

namespace Database\Factories;

use App\Models\Source;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Source>
 */
class SourceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'slug' => str($name)->slug()->toString(),
            'name' => $name,
            'is_enabled' => true,
            'is_private_only' => false,
            'retention_hours' => null,
            'keeps_price_history' => true,
        ];
    }

    public function disabled(): static
    {
        return $this->state(['is_enabled' => false]);
    }

    public function retainedFor(int $hours): static
    {
        return $this->state(['retention_hours' => $hours]);
    }
}
