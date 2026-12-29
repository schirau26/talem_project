<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Learner;
use App\Models\Payment;
use App\Models\ReceivedPaymentMethod;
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
            'payment_method_id' => fn (): int => $this->methodIdByName('Cash', false, 1),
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
            'payment_method_id' => $this->methodIdByName('EFT', true, 2),
            'reference' => 'EFT-1001',
        ]);
    }

    /**
     * Find or create a named payment method for factory payments.
     */
    protected function methodIdByName(string $name, bool $requiresReference, int $sortOrder): int
    {
        return ReceivedPaymentMethod::query()->firstOrCreate(
            ['name' => $name],
            [
                'requires_reference' => $requiresReference,
                'is_active' => true,
                'sort_order' => $sortOrder,
            ],
        )->id;
    }
}
