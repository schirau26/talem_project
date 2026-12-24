<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Learner;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'application_number' => 'TALEM-'.fake()->unique()->numerify('2027-####'),
            'learner_id' => Learner::factory(),
            'academic_year_id' => AcademicYear::factory(),
            'school_class_id' => SchoolClass::factory(),
            'starts_on' => '2027-01-13',
            'is_reregistration' => false,
            'health_condition' => fake()->optional()->sentence(),
            'emergency_transport_allowed' => true,
            'status' => ApplicationStatus::Draft,
            'declaration_accepted' => false,
            'signed_on' => null,
            'signed_by_guardian_id' => null,
        ];
    }

    public function enrolled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ApplicationStatus::Enrolled,
            'declaration_accepted' => true,
        ]);
    }
}
