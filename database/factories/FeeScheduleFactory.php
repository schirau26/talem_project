<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\AcademicYear;
use App\Models\FeeSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeSchedule>
 */
class FeeScheduleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $paymentMethod = fake()->randomElement(PaymentMethod::cases());

        return [
            'academic_year_id' => AcademicYear::factory(),
            'school_class_id' => null,
            'payment_method' => $paymentMethod,
            'amount' => $paymentMethod->defaultAmount(),
            'due_day' => 5,
            'is_active' => true,
        ];
    }

    public function monthly(): static
    {
        return $this->state(fn (array $attributes): array => [
            'payment_method' => PaymentMethod::Monthly,
            'amount' => PaymentMethod::Monthly->defaultAmount(),
        ]);
    }

    public function fullTerm(): static
    {
        return $this->state(fn (array $attributes): array => [
            'payment_method' => PaymentMethod::FullTerm,
            'amount' => PaymentMethod::FullTerm->defaultAmount(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
