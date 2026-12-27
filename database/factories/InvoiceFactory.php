<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Invoice;
use App\Models\Learner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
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
            'code' => null,
            'description' => 'January 2027 monthly fee',
            'amount' => '500.00',
            'due_on' => '2027-01-05',
            'status' => InvoiceStatus::Unpaid,
            'period_start' => '2027-01-01',
            'period_end' => '2027-01-31',
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => InvoiceStatus::Paid,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => InvoiceStatus::Cancelled,
        ]);
    }
}
