<?php

namespace App\Actions;

use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Support\LearnerAccount;
use Illuminate\Support\Facades\DB;

class RecordPayment
{
    /**
     * Save a received payment and apply it to the oldest open invoices first.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Payment
    {
        return DB::transaction(function () use ($data): Payment {
            $learner = Learner::query()->findOrFail($data['learner_id']);

            $payment = Payment::query()->create([
                'learner_id' => $learner->id,
                'guardian_id' => $data['guardian_id'] ?? null,
                'amount' => LearnerAccount::normalize((string) $data['amount']),
                'payment_method_id' => $data['method'],
                'paid_on' => $data['paid_on'],
                'reference' => $data['reference'] ?? null,
                'received_by_user_id' => $data['received_by_user_id'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => PaymentStatus::Recorded,
            ]);

            $remaining = LearnerAccount::normalize((string) $payment->amount);

            $invoices = Invoice::query()
                ->whereBelongsTo($learner)
                ->open()
                ->with(['allocations.payment'])
                ->orderBy('due_on')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($invoices as $invoice) {
                if (LearnerAccount::compare($remaining, '0.00') <= 0) {
                    break;
                }

                $invoice->load(['allocations.payment']);
                $amountDue = $invoice->amount_due;

                if (LearnerAccount::compare($amountDue, '0.00') <= 0) {
                    $invoice->refreshStatus();

                    continue;
                }

                $allocationAmount = LearnerAccount::compare($remaining, $amountDue) < 0
                    ? $remaining
                    : $amountDue;

                PaymentAllocation::query()->create([
                    'payment_id' => $payment->id,
                    'invoice_id' => $invoice->id,
                    'amount' => $allocationAmount,
                ]);

                $remaining = LearnerAccount::subtract($remaining, $allocationAmount);
                $invoice->refreshStatus();
            }

            return $payment->refresh();
        });
    }
}
