<?php

namespace Database\Factories;

use App\Enums\LearnerEnrolmentItemStatus;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\EnrolmentItem;
use App\Models\Learner;
use App\Models\LearnerEnrolmentItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearnerEnrolmentItem>
 */
class LearnerEnrolmentItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'learner_id' => Learner::factory(),
            'application_id' => Application::factory(),
            'academic_year_id' => AcademicYear::factory(),
            'enrolment_item_id' => EnrolmentItem::factory(),
            'amount' => '100.00',
            'status' => LearnerEnrolmentItemStatus::Outstanding,
            'recorded_on' => null,
            'recorded_by_user_id' => null,
            'notes' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => LearnerEnrolmentItemStatus::Paid,
            'recorded_on' => '2026-01-10',
        ]);
    }

    public function received(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => LearnerEnrolmentItemStatus::Received,
            'amount' => null,
            'recorded_on' => '2026-01-10',
        ]);
    }
}
