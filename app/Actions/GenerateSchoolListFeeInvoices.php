<?php

namespace App\Actions;

use App\Enums\InvoiceStatus;
use App\Models\Application;
use App\Models\FeeSchedule;
use App\Models\Invoice;
use App\Models\SchoolListFee;
use Carbon\CarbonImmutable;

class GenerateSchoolListFeeInvoices
{
    /**
     * Create any missing extra fee invoices for a live application.
     *
     * Issued invoices keep their original amounts if Master data prices later change.
     */
    public function handle(Application $application): void
    {
        $application->loadMissing(['academicYear']);

        if ($application->isArchived() || $application->learner_id === null || $application->academicYear === null) {
            return;
        }

        $fees = SchoolListFee::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($fees->isEmpty()) {
            return;
        }

        $existingCodes = $application->invoices()
            ->whereNotNull('code')
            ->pluck('code')
            ->all();

        $dueOn = $this->dueDate($application);
        $periodStart = $dueOn->startOfMonth();
        $periodEnd = $dueOn->endOfMonth();
        $yearEnd = $application->academicYear->ends_on
            ? CarbonImmutable::parse($application->academicYear->ends_on)->startOfDay()
            : $periodEnd;

        if ($periodEnd->gt($yearEnd)) {
            $periodEnd = $yearEnd;
        }

        foreach ($fees as $fee) {
            if (in_array($fee->code, $existingCodes, true)) {
                continue;
            }

            Invoice::query()->create([
                'learner_id' => $application->learner_id,
                'application_id' => $application->id,
                'academic_year_id' => $application->academic_year_id,
                'code' => $fee->code,
                'description' => $fee->name,
                'amount' => $fee->amountFor((bool) $application->is_reregistration),
                'due_on' => $dueOn->toDateString(),
                'status' => InvoiceStatus::Unpaid,
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
            ]);
        }
    }

    /**
     * Add missing extra invoices to current live applications.
     */
    public function backfillLiveApplications(): void
    {
        Application::query()
            ->active()
            ->with(['academicYear'])
            ->orderBy('id')
            ->each(fn (Application $application) => $this->handle($application));
    }

    protected function dueDate(Application $application): CarbonImmutable
    {
        $academicYear = $application->academicYear;
        $startsOn = $application->starts_on
            ? CarbonImmutable::parse($application->starts_on)->startOfDay()
            : ($academicYear->starts_on
                ? CarbonImmutable::parse($academicYear->starts_on)->startOfDay()
                : CarbonImmutable::create((int) $academicYear->name, 1, 1));

        $dueDay = FeeSchedule::forAcademicYear($application->academic_year_id)?->due_day;

        if ($dueDay === null) {
            return $startsOn;
        }

        $day = min(max($dueDay, 1), $startsOn->daysInMonth);

        return $startsOn->day($day);
    }
}
