<?php

namespace App\Actions;

use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class GeneratePaymentReceipt
{
    /**
     * Build the Talem receipt PDF, store it, and save the path on the payment.
     */
    public function handle(Payment $payment): Payment
    {
        $payment->loadMissing(['learner', 'allocations.invoice']);

        $path = 'payments/'.$payment->id.'/receipt.pdf';
        $pdf = Pdf::loadView('pdf.payment-receipt', [
            'payment' => $payment,
            'receiptAmount' => fn (string $amount): string => $this->formatAmount($amount),
            'recordedAt' => $payment->created_at?->timezone('Africa/Windhoek')->format('d/m/y H:i') ?? '',
            'logoPath' => public_path('images/brand/logo.png'),
        ])->setPaper('a4');

        Storage::disk('local')->put($path, $pdf->output());

        $payment->forceFill([
            'receipt_path' => $path,
        ])->save();

        return $payment->refresh();
    }

    /**
     * Download file name such as EF061-01-receipt.pdf.
     */
    public function downloadName(Payment $payment): string
    {
        $reference = filled($payment->reference)
            ? str_replace('/', '-', (string) $payment->reference)
            : 'payment-'.$payment->id;

        return $reference.'-receipt.pdf';
    }

    /**
     * Show amounts in the receipt style, for example N$500,00.
     */
    public function formatAmount(string $amount): string
    {
        return 'N$'.number_format((float) $amount, 2, ',', '');
    }
}
