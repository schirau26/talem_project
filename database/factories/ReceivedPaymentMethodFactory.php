<?php

namespace Database\Factories;

use App\Models\ReceivedPaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ReceivedPaymentMethod>
 */
class ReceivedPaymentMethodFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => Str::title($name),
            'requires_reference' => false,
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 20),
        ];
    }

    public function cash(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => 'Cash',
            'requires_reference' => false,
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    public function eft(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => 'EFT',
            'requires_reference' => true,
            'is_active' => true,
            'sort_order' => 2,
        ]);
    }

    public function card(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => 'Card',
            'requires_reference' => true,
            'is_active' => true,
            'sort_order' => 3,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
