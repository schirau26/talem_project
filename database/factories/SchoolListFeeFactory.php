<?php

namespace Database\Factories;

use App\Models\SchoolListFee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolListFee>
 */
class SchoolListFeeFactory extends Factory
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
            'amount' => '100.00',
            'reregistration_amount' => null,
            'sort_order' => 1,
            'is_active' => true,
        ];
    }
}
