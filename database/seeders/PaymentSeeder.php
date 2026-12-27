<?php

namespace Database\Seeders;

use App\Actions\RecordPayment;
use App\Actions\ReversePayment;
use App\Models\Learner;
use App\Models\ReceivedPaymentMethod;
use App\Models\User;
use Illuminate\Database\Seeder;

class PaymentSeeder extends Seeder
{
    /**
     * Record sample payments that cover paid, partial, unpaid, overdue, and reversed cases.
     */
    public function run(): void
    {
        $receivedByUserId = User::query()->where('email', 'test@example.com')->value('id');

        if ($receivedByUserId === null) {
            return;
        }

        $recordPayment = app(RecordPayment::class);
        $reversePayment = app(ReversePayment::class);
        $methodIds = [
            'cash' => ReceivedPaymentMethod::query()->where('name', 'Cash')->value('id'),
            'eft' => ReceivedPaymentMethod::query()->where('name', 'EFT')->value('id'),
            'card' => ReceivedPaymentMethod::query()->where('name', 'Card')->value('id'),
        ];

        if (in_array(null, $methodIds, true)) {
            return;
        }

        foreach ($this->paymentScenarios() as $scenario) {
            $learner = $this->findLearner($scenario['first_names'], $scenario['surname']);

            if ($learner === null) {
                continue;
            }

            $guardianId = $learner->guardians()
                ->wherePivot('is_primary', true)
                ->value('guardians.id');

            foreach ($scenario['payments'] as $paymentData) {
                $payment = $recordPayment->handle([
                    'learner_id' => $learner->id,
                    'guardian_id' => $guardianId,
                    'amount' => $paymentData['amount'],
                    'method' => $methodIds[$paymentData['method']],
                    'paid_on' => $paymentData['paid_on'],
                    'reference' => $paymentData['reference'] ?? null,
                    'received_by_user_id' => $receivedByUserId,
                    'notes' => $paymentData['notes'],
                    'items' => ['school_fees'],
                ]);

                if (($paymentData['reverse'] ?? false) === true) {
                    $reversePayment->handle($payment);
                }
            }
        }
    }

    /**
     * @return list<array{
     *     first_names: string,
     *     surname: string,
     *     payments: list<array{
     *         amount: string,
     *         method: string,
     *         paid_on: string,
     *         notes: string,
     *         reference?: string,
     *         reverse?: bool
     *     }>
     * }>
     */
    protected function paymentScenarios(): array
    {
        return [
            [
                'first_names' => 'Ben',
                'surname' => 'Shilongo',
                'payments' => [
                    [
                        'amount' => '250.00',
                        'method' => 'cash',
                        'paid_on' => '2026-01-10',
                        'notes' => 'Partial January payment for sibling Ben.',
                    ],
                ],
            ],
            [
                'first_names' => 'Cara',
                'surname' => 'Shilongo',
                'payments' => [
                    [
                        'amount' => '2000.00',
                        'method' => 'eft',
                        'paid_on' => '2026-01-12',
                        'reference' => 'EFT-CARA-T1',
                        'notes' => 'Term 1 paid. Term 2 and Term 3 still open.',
                    ],
                ],
            ],
            [
                'first_names' => 'Helvi',
                'surname' => 'Amupolo',
                'payments' => $this->monthlyPayments(
                    amount: '500.00',
                    method: 'cash',
                    months: range(1, 12),
                    notes: 'Fully paid monthly account.',
                ),
            ],
            [
                'first_names' => 'Immanuel',
                'surname' => 'Shikongo',
                'payments' => [
                    [
                        'amount' => '3000.00',
                        'method' => 'eft',
                        'paid_on' => '2026-06-10',
                        'reference' => 'EFT-IMMANUEL-H1',
                        'notes' => 'Paid January to June. July to December unpaid.',
                    ],
                ],
            ],
            [
                'first_names' => 'Johanna',
                'surname' => 'Nekongo',
                'payments' => [
                    [
                        'amount' => '5500.00',
                        'method' => 'cash',
                        'paid_on' => '2026-12-08',
                        'notes' => 'Paid January to November. December still outstanding.',
                    ],
                ],
            ],
            [
                'first_names' => 'Kaino',
                'surname' => 'Uushona',
                'payments' => [
                    [
                        'amount' => '500.00',
                        'method' => 'card',
                        'paid_on' => '2026-01-09',
                        'reference' => 'CARD-KAINO-REV',
                        'notes' => 'January payment later reversed.',
                        'reverse' => true,
                    ],
                ],
            ],
            [
                'first_names' => 'Lukas',
                'surname' => 'Nghipandulwa',
                'payments' => [
                    [
                        'amount' => '6000.00',
                        'method' => 'card',
                        'paid_on' => '2026-09-15',
                        'reference' => 'CARD-LUKAS-YEAR',
                        'notes' => 'All three term invoices paid.',
                    ],
                ],
            ],
            [
                'first_names' => 'Naftal',
                'surname' => 'Kambonde',
                'payments' => [
                    [
                        'amount' => '750.00',
                        'method' => 'cash',
                        'paid_on' => '2026-02-03',
                        'notes' => 'Overpayment: January paid, February partial.',
                    ],
                ],
            ],
            [
                'first_names' => 'Olivia',
                'surname' => 'Tjombe',
                'payments' => [
                    [
                        'amount' => '500.00',
                        'method' => 'eft',
                        'paid_on' => '2026-06-04',
                        'reference' => 'EFT-OLIVIA-JUN',
                        'notes' => 'Mid-year starter paid June only.',
                    ],
                ],
            ],
            [
                'first_names' => 'Petrus',
                'surname' => 'Iiyambo',
                'payments' => [
                    [
                        'amount' => '500.00',
                        'method' => 'cash',
                        'paid_on' => '2026-01-08',
                        'notes' => 'January paid in cash.',
                    ],
                    [
                        'amount' => '1000.00',
                        'method' => 'eft',
                        'paid_on' => '2026-03-06',
                        'reference' => 'EFT-PETRUS-FEB-MAR',
                        'notes' => 'February and March paid by EFT.',
                    ],
                ],
            ],
        ];
    }

    /**
     * Build one monthly payment per listed month.
     *
     * @param  list<int>  $months
     * @return list<array{amount: string, method: string, paid_on: string, notes: string}>
     */
    protected function monthlyPayments(
        string $amount,
        string $method,
        array $months,
        string $notes,
    ): array {
        $payments = [];

        foreach ($months as $month) {
            $payments[] = [
                'amount' => $amount,
                'method' => $method,
                'paid_on' => sprintf('2026-%02d-08', $month),
                'notes' => $notes,
            ];
        }

        return $payments;
    }

    protected function findLearner(string $firstNames, string $surname): ?Learner
    {
        return Learner::query()
            ->where('first_names', $firstNames)
            ->where('surname', $surname)
            ->first();
    }
}
