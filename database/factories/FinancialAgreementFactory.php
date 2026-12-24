<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Application;
use App\Models\FinancialAgreement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinancialAgreement>
 */
class FinancialAgreementFactory extends Factory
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
            'application_id' => Application::factory(),
            'payment_method' => $paymentMethod,
            'amount_per_month' => $paymentMethod->defaultAmount(),
            'payment_starts_on' => '2027-01-05',
            'signed_by_guardian_id' => null,
            'signed_on' => null,
        ];
    }
}
