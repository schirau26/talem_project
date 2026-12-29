<?php

namespace Database\Factories;

use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolClass>
 */
class SchoolClassFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'sort_order' => fake()->numberBetween(1, 20),
        ];
    }

    public function nursery(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => 'Nursery',
            'sort_order' => 1,
        ]);
    }

    public function ecd(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => 'Early Childhood Development (ECD)',
            'sort_order' => 2,
        ]);
    }
}
