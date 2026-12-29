<?php

namespace App\Actions;

use App\Enums\PaymentStatus;
use App\Models\Learner;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Support\LearnerAccount;
use App\Support\PaymentItemChoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordPayment
{
    public function __construct(
        private GeneratePaymentReference $generatePaymentReference,
        private GeneratePaymentReceipt $generatePaymentReceipt,
    ) {}

    /**
     * Save a received payment and apply it to the ticked items.
     *
     * Extra items are paid first, in Master data order. School fees then pay
     * the oldest open tuition invoices. Unticked invoices are left unpaid.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Payment
    {
        return DB::transaction(function () use ($data): Payment {
            $learner = Learner::query()->whereKey($data['learner_id'])->lockForUpdate()->firstOrFail();
            $learner->payments()->lockForUpdate()->get();
            $items = array_values(array_filter(
                array_map(strval(...), $data['items'] ?? []),
                fn (string $item): bool => $item !== '',
            ));
            $amount = LearnerAccount::normalize((string) $data['amount']);
            $invoices = PaymentItemChoice::invoicesFor($learner, $items, true);
            $remainingDue = PaymentItemChoice::remainingDue($learner, $items);

            if ($items === [] || LearnerAccount::compare($remainingDue, '0.00') <= 0) {
                throw ValidationException::withMessages([
                    'items' => 'Choose at least one item to pay.',
                ]);
            }

            if (LearnerAccount::compare($amount, $remainingDue) > 0) {
                throw ValidationException::withMessages([
                    'amount' => 'The payment is more than the remaining due of the ticked items.',
                ]);
            }

            $payment = Payment::query()->create([
                'learner_id' => $learner->id,
                'guardian_id' => $data['guardian_id'] ?? null,
                'amount' => $amount,
                'payment_method_id' => $data['method'],
                'paid_on' => $data['paid_on'],
                'reference' => $this->generatePaymentReference->handle($learner),
                'received_by_user_id' => $data['received_by_user_id'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => PaymentStatus::Recorded,
            ]);

            $remaining = $amount;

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

            return $this->generatePaymentReceipt->handle($payment->refresh());
        });
    }
}
