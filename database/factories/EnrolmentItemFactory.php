<?php

namespace Database\Factories;

use App\Enums\EnrolmentItemKind;
use App\Models\EnrolmentItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EnrolmentItem>
 */
class EnrolmentItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->slug(2),
            'name' => fake()->words(2, true),
            'kind' => EnrolmentItemKind::Paid,
            'amount' => '100.00',
            'reregistration_amount' => null,
            'gender' => null,
            'school_class_id' => null,
            'term_number' => null,
            'description' => null,
            'sort_order' => 1,
            'is_active' => true,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'kind' => EnrolmentItemKind::Paid,
            'amount' => $attributes['amount'] ?? '100.00',
        ]);
    }

    public function received(): static
    {
        return $this->state(fn (array $attributes): array => [
            'kind' => EnrolmentItemKind::Received,
            'amount' => null,
            'reregistration_amount' => null,
        ]);
    }
}
