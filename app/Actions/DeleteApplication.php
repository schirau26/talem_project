<?php

namespace App\Actions;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Application;
use App\Models\Guardian;
use App\Models\Invoice;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DeleteApplication
{
    /**
     * Delete an application and remove the child or parent only when they have no remaining links.
     */
    public function handle(Application $application): void
    {
        $documentPaths = array_values(array_filter([
            $application->application_form_path,
            $application->financial_agreement_path,
            $application->parent_id_document_path,
            $application->birth_certificate_path,
        ]));

        DB::transaction(function () use ($application): void {
            $application->load(['learner.guardians', 'invoices.allocations.payment']);

            $hasRecordedPayments = $application->invoices
                ->flatMap(fn (Invoice $invoice) => $invoice->allocations)
                ->contains(fn ($allocation): bool => $allocation->payment?->status === PaymentStatus::Recorded);

            $learnerHasPayments = $application->learner?->payments()->exists() ?? false;
            $isLastApplication = $application->learner !== null
                && $application->learner->applications()->whereKeyNot($application->id)->doesntExist();

            if ($hasRecordedPayments || ($isLastApplication && $learnerHasPayments)) {
                throw ValidationException::withMessages([
                    'application' => 'This application cannot be deleted while recorded payments exist.',
                ]);
            }

            $application->invoices()->update(['status' => InvoiceStatus::Cancelled]);

            $learner = $application->learner;
            /** @var Collection<int, Guardian> $guardians */
            $guardians = $learner?->guardians ?? collect();

            $application->delete();

            if ($learner === null) {
                return;
            }

            if ($learner->applications()->exists()) {
                return;
            }

            $learner->delete();

            $guardians->each(function (Guardian $guardian): void {
                if (! $guardian->learners()->exists()) {
                    $guardian->delete();
                }
            });
        });

        if ($documentPaths !== []) {
            Storage::disk('local')->delete($documentPaths);
        }
    }
}
