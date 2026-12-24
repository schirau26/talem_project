<?php

namespace App\Actions;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class ReversePayment
{
    /**
     * Reverse a recorded payment and restore the invoices it had paid.
     */
    public function handle(Payment $payment): Payment
    {
        return DB::transaction(function () use ($payment): Payment {
            $payment->load(['allocations.invoice']);

            if ($payment->status === PaymentStatus::Reversed) {
                return $payment;
            }

            $invoices = $payment->allocations
                ->map(fn ($allocation) => $allocation->invoice)
                ->filter();

            $payment->update(['status' => PaymentStatus::Reversed]);

            foreach ($invoices as $invoice) {
                $invoice->refreshStatus();
            }

            return $payment->refresh();
        });
    }
}
