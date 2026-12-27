<?php

namespace App\Actions;

use App\Models\Application;
use App\Models\Invoice;
use App\Models\LearnerEnrolmentItem;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class ArchiveLearnerHistory
{
    /**
     * Move a learner's earlier applications and related records out of the live pages.
     */
    public function handle(Application $newApplication): void
    {
        DB::transaction(function () use ($newApplication): void {
            $archivedAt = now();

            $previousApplicationIds = Application::query()
                ->where('learner_id', $newApplication->learner_id)
                ->whereKeyNot($newApplication->id)
                ->whereNull('archived_at')
                ->pluck('id');

            if ($previousApplicationIds->isEmpty()) {
                return;
            }

            Application::query()
                ->whereIn('id', $previousApplicationIds)
                ->update(['archived_at' => $archivedAt]);

            Invoice::query()
                ->whereIn('application_id', $previousApplicationIds)
                ->update(['archived_at' => $archivedAt]);

            LearnerEnrolmentItem::query()
                ->whereIn('application_id', $previousApplicationIds)
                ->update(['archived_at' => $archivedAt]);

            $payments = Payment::query()
                ->where('learner_id', $newApplication->learner_id)
                ->whereNull('archived_at')
                ->whereHas('allocations')
                ->with('allocations.invoice')
                ->get();

            foreach ($payments as $payment) {
                $allocatedInvoices = $payment->allocations
                    ->map(fn ($allocation) => $allocation->invoice)
                    ->filter();

                if ($allocatedInvoices->isEmpty()) {
                    continue;
                }

                $everyInvoiceIsArchived = $allocatedInvoices->every(
                    fn (Invoice $invoice): bool => $invoice->archived_at !== null,
                );

                if ($everyInvoiceIsArchived) {
                    $payment->update(['archived_at' => $archivedAt]);
                }
            }
        });
    }
}
