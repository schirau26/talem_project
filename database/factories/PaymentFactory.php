<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Enums\ReceivedPaymentMethod;
use App\Models\Learner;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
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
            'guardian_id' => null,
            'amount' => '500.00',
            'method' => ReceivedPaymentMethod::Cash,
            'paid_on' => '2027-01-10',
            'reference' => null,
            'received_by_user_id' => User::factory(),
            'notes' => null,
            'status' => PaymentStatus::Recorded,
        ];
    }

    public function reversed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PaymentStatus::Reversed,
        ]);
    }

    public function eft(): static
    {
        return $this->state(fn (array $attributes): array => [
            'method' => ReceivedPaymentMethod::Eft,
            'reference' => 'EFT-1001',
        ]);
    }
}
