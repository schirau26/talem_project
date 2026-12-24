<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Models\Guardian;
use App\Models\Learner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Learner>
 */
class LearnerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_names' => fake()->firstName(),
            'surname' => fake()->lastName(),
            'date_of_birth' => fake()->dateTimeBetween('-12 years', '-3 years')->format('Y-m-d'),
            'gender' => fake()->randomElement(Gender::cases()),
            'nationality' => 'Namibian',
            'home_language' => fake()->randomElement(['Oshiwambo', 'English', 'Afrikaans']),
        ];
    }

    /**
     * Attach one primary guardian to the learner.
     */
    public function withOneGuardian(): static
    {
        return $this->hasAttached(
            Guardian::factory(),
            [
                'relationship' => 'Mother',
                'is_primary' => true,
            ],
        );
    }

    /**
     * Attach a primary guardian and a second guardian to the learner.
     */
    public function withTwoGuardians(): static
    {
        return $this
            ->hasAttached(
                Guardian::factory(),
                [
                    'relationship' => 'Mother',
                    'is_primary' => true,
                ],
            )
            ->hasAttached(
                Guardian::factory(),
                [
                    'relationship' => 'Father',
                    'is_primary' => false,
                ],
            );
    }
}
