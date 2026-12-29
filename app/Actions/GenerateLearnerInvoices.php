<?php

namespace App\Actions;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\Application;
use App\Models\FeeSchedule;
use App\Models\Invoice;
use App\Support\AcademicYearTerms;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class GenerateLearnerInvoices
{
    public function __construct(private GenerateSchoolListFeeInvoices $generateSchoolListFeeInvoices) {}

    /**
     * Create the year's invoices for a saved application.
     *
     * Existing invoices are left unchanged so later fee edits cannot rewrite issued bills.
     */
    public function handle(Application $application): void
    {
        $application->loadMissing(['financialAgreement', 'academicYear', 'learner']);

        $this->createTuitionInvoices($application);
        $this->generateSchoolListFeeInvoices->handle($application);
    }

    /**
     * Create monthly or term tuition invoices when the application does not have them yet.
     */
    protected function createTuitionInvoices(Application $application): void
    {
        if ($application->invoices()->tuition()->exists()) {
            return;
        }

        $agreement = $application->financialAgreement;
        $academicYear = $application->academicYear;

        if ($agreement === null || $academicYear === null || $application->learner_id === null) {
            return;
        }

        $paymentMethod = $agreement->payment_method ?? PaymentMethod::Monthly;
        $amount = $agreement->amount_per_month ?? $paymentMethod->defaultAmount();
        $schedule = FeeSchedule::forAcademicYear($application->academic_year_id);
        $dueDay = $schedule?->due_day;

        $periods = $paymentMethod === PaymentMethod::FullTerm
            ? $this->termPeriods($application)
            : $this->monthlyPeriods($application);

        foreach ($periods as $period) {
            Invoice::query()->create([
                'learner_id' => $application->learner_id,
                'application_id' => $application->id,
                'academic_year_id' => $application->academic_year_id,
                'code' => null,
                'description' => $period['description'],
                'amount' => $amount,
                'due_on' => $this->dueDate($period['starts_on'], $dueDay, $paymentMethod)->toDateString(),
                'status' => InvoiceStatus::Unpaid,
                'period_start' => $period['starts_on']->toDateString(),
                'period_end' => $period['ends_on']->toDateString(),
            ]);
        }
    }

    /**
     * @return Collection<int, array{description: string, starts_on: CarbonImmutable, ends_on: CarbonImmutable}>
     */
    protected function monthlyPeriods(Application $application): Collection
    {
        $academicYear = $application->academicYear;
        $yearStart = $academicYear->starts_on
            ? CarbonImmutable::parse($academicYear->starts_on)->startOfDay()
            : CarbonImmutable::create((int) $academicYear->name, 1, 1);
        $yearEnd = $academicYear->ends_on
            ? CarbonImmutable::parse($academicYear->ends_on)->startOfDay()
            : CarbonImmutable::create((int) $academicYear->name, 12, 31);

        $startsOn = $application->financialAgreement?->payment_starts_on
            ? CarbonImmutable::parse($application->financialAgreement->payment_starts_on)->startOfDay()
            : $yearStart;

        if ($startsOn->lt($yearStart)) {
            $startsOn = $yearStart;
        }

        $cursor = $startsOn->startOfMonth();
        $lastMonth = $yearEnd->startOfMonth();
        $periods = collect();

        while ($cursor->lte($lastMonth)) {
            $periodStart = $cursor;
            $periodEnd = $cursor->endOfMonth();

            if ($periodEnd->gt($yearEnd)) {
                $periodEnd = $yearEnd;
            }

            $periods->push([
                'description' => $cursor->format('F Y').' monthly fee',
                'starts_on' => $periodStart,
                'ends_on' => $periodEnd,
            ]);

            $cursor = $cursor->addMonth();
        }

        return $periods;
    }

    /**
     * @return Collection<int, array{description: string, starts_on: CarbonImmutable, ends_on: CarbonImmutable}>
     */
    protected function termPeriods(Application $application): Collection
    {
        return collect(AcademicYearTerms::for($application->academicYear))
            ->map(fn (array $term): array => [
                'description' => 'Term '.$term['number'].' '.$application->academicYear->name.' fee',
                'starts_on' => $term['starts_on'],
                'ends_on' => $term['ends_on'],
            ]);
    }

    protected function dueDate(CarbonImmutable $periodStart, ?int $dueDay, PaymentMethod $paymentMethod): CarbonImmutable
    {
        if ($dueDay === null) {
            return $paymentMethod === PaymentMethod::FullTerm
                ? $periodStart
                : $periodStart->day(min(5, $periodStart->daysInMonth));
        }

        $day = min(max($dueDay, 1), $periodStart->daysInMonth);

        return $periodStart->day($day);
    }
}
