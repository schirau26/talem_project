<?php

namespace App\Actions;

use App\Models\Invoice;
use App\Models\Learner;
use App\Support\LearnerAccount;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

class GenerateLearnerArrearsStatement
{
    /**
     * Build a live arrears PDF for one learner.
     *
     * The file is not stored, because overdue amounts change after each payment.
     */
    public function handle(Learner $learner): string
    {
        $invoices = $this->overdueInvoices($learner);

        return Pdf::loadView('pdf.learner-arrears', [
            'learner' => $learner,
            'invoices' => $invoices,
            'statementRef' => $this->statementRef($learner),
            'generatedAt' => now()->timezone('Africa/Windhoek')->format('d/m/y H:i'),
            'totalArrears' => LearnerAccount::arrears($learner),
            'statementAmount' => fn (string $amount): string => $this->formatAmount($amount),
            'logoPath' => public_path('images/brand/logo.png'),
        ])->setPaper('a4')->output();
    }

    /**
     * Download file name such as EF061-arrears.pdf.
     */
    public function downloadName(Learner $learner): string
    {
        return $this->statementRef($learner).'-arrears.pdf';
    }

    /**
     * Show amounts in the receipt style, for example N$500,00.
     */
    public function formatAmount(string $amount): string
    {
        return 'N$'.number_format((float) $amount, 2, ',', '');
    }

    /**
     * Overdue live invoices, oldest due date first.
     *
     * @return Collection<int, Invoice>
     */
    public function overdueInvoices(Learner $learner): Collection
    {
        $learner->loadMissing(['invoices.allocations.payment']);

        return $learner->invoices
            ->filter(fn (Invoice $invoice): bool => $invoice->isOverdue())
            ->sortBy(fn (Invoice $invoice): string => ($invoice->due_on?->toDateString() ?? '').'|'.str_pad((string) $invoice->id, 10, '0', STR_PAD_LEFT))
            ->values();
    }

    protected function statementRef(Learner $learner): string
    {
        return filled($learner->student_number)
            ? (string) $learner->student_number
            : 'learner-'.$learner->id;
    }
}
