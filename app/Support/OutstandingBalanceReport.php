<?php

namespace App\Support;

use App\Models\Invoice;
use App\Models\Learner;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class OutstandingBalanceReport
{
    /**
     * Build school, class, and learner outstanding figures from started invoices.
     *
     * Totals use the as-of date: today for the current month, or the last day
     * of a past or future selected month.
     *
     * @param  array{month?: string|null, academic_year_id?: int|null, school_class_id?: int|null, search?: string|null}  $filters
     * @return array{
     *     month: string,
     *     as_of: CarbonImmutable,
     *     school: array{generated: string, collected: string, outstanding: string, collection_rate: string, outstanding_learners: int, overdue: string},
     *     class_summary: array{generated: string, collected: string, outstanding: string, collection_rate: string, outstanding_learners: int, overdue: string}|null,
     *     learner_summaries: Collection<int, array{learner_id: int, learner_name: string, generated: string, collected: string, outstanding: string, overdue: string}>,
     *     class_breakdown: Collection<int, array{class_name: string, generated: string, collected: string, outstanding: string, collection_rate: string}>,
     *     outstanding_rows: Collection<int, array{invoice_id: int, learner_id: int, learner_name: string, class_name: string, description: string, amount: string, paid: string, due: string, overdue: bool}>
     * }
     */
    public function build(array $filters): array
    {
        $month = filled($filters['month'] ?? null) ? (string) $filters['month'] : now()->format('Y-m');
        $monthStart = CarbonImmutable::createFromFormat('Y-m-d', $month.'-01')->startOfDay();
        $asOf = $this->asOfDate($monthStart);
        $startedInvoices = $this->startedInvoices($filters, $asOf);

        $classId = $filters['school_class_id'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));

        $classInvoices = $classId === null
            ? collect()
            : $startedInvoices->filter(
                fn (Invoice $invoice): bool => (int) $invoice->application?->school_class_id === (int) $classId,
            );

        $learnerSummaries = $search === ''
            ? collect()
            : $this->learnerSummaries($startedInvoices, $search);

        return [
            'month' => $month,
            'as_of' => $asOf,
            'school' => $this->totals($startedInvoices),
            'class_summary' => $classId === null ? null : $this->totals($classInvoices),
            'learner_summaries' => $learnerSummaries,
            'class_breakdown' => $this->classBreakdown($startedInvoices),
            'outstanding_rows' => $this->outstandingRows($startedInvoices, $monthStart, $classId, $search),
        ];
    }

    /**
     * CSV rows for learners who still owe for the selected month.
     *
     * @param  Collection<int, array{invoice_id: int, learner_id: int, learner_name: string, class_name: string, description: string, amount: string, paid: string, due: string, overdue: bool}>  $rows
     * @return Collection<int, array<string, string>>
     */
    public function csvRows(Collection $rows): Collection
    {
        return $rows->map(fn (array $row): array => [
            'Learner' => $row['learner_name'],
            'Class' => $row['class_name'],
            'Invoice' => $row['description'],
            'Amount' => $row['amount'],
            'Paid' => $row['paid'],
            'Still due' => $row['due'],
            'Overdue' => $row['overdue'] ? 'Yes' : 'No',
        ]);
    }

    protected function asOfDate(CarbonImmutable $monthStart): CarbonImmutable
    {
        $monthEnd = $monthStart->endOfMonth();
        $today = CarbonImmutable::today();

        if ($monthStart->isSameMonth($today)) {
            return $today;
        }

        return $monthEnd;
    }

    /**
     * @param  array{academic_year_id?: int|null}  $filters
     * @return Collection<int, Invoice>
     */
    protected function startedInvoices(array $filters, CarbonImmutable $asOf): Collection
    {
        return Invoice::query()
            ->with(['learner', 'application.schoolClass', 'allocations.payment'])
            ->notCancelled()
            ->startedBy($asOf)
            ->when(
                filled($filters['academic_year_id'] ?? null),
                fn ($query) => $query->where('academic_year_id', $filters['academic_year_id']),
            )
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     * @return array{generated: string, collected: string, outstanding: string, collection_rate: string, outstanding_learners: int, overdue: string}
     */
    protected function totals(Collection $invoices): array
    {
        $generated = '0.00';
        $collected = '0.00';
        $overdue = '0.00';
        $outstandingLearnerIds = [];

        foreach ($invoices as $invoice) {
            $generated = LearnerAccount::add($generated, (string) $invoice->amount);
            $collected = LearnerAccount::add($collected, $invoice->amount_paid);

            if ($invoice->isOverdue()) {
                $overdue = LearnerAccount::add($overdue, $invoice->amount_due);
            }

            if (LearnerAccount::compare($invoice->amount_due, '0.00') > 0) {
                $outstandingLearnerIds[$invoice->learner_id] = true;
            }
        }

        return [
            'generated' => $generated,
            'collected' => $collected,
            'outstanding' => LearnerAccount::subtract($generated, $collected),
            'collection_rate' => $this->collectionRate($collected, $generated),
            'outstanding_learners' => count($outstandingLearnerIds),
            'overdue' => $overdue,
        ];
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     * @return Collection<int, array{class_name: string, generated: string, collected: string, outstanding: string, collection_rate: string}>
     */
    protected function classBreakdown(Collection $invoices): Collection
    {
        return $invoices
            ->groupBy(fn (Invoice $invoice): string => (string) ($invoice->application?->school_class_id ?? '0'))
            ->map(function (Collection $group): array {
                /** @var Invoice $first */
                $first = $group->first();
                $totals = $this->totals($group);

                return [
                    'class_name' => $first->application?->schoolClass?->name ?? 'Unknown',
                    'generated' => $totals['generated'],
                    'collected' => $totals['collected'],
                    'outstanding' => $totals['outstanding'],
                    'collection_rate' => $totals['collection_rate'],
                ];
            })
            ->sortBy('class_name')
            ->values();
    }

    /**
     * @param  Collection<int, Invoice>  $startedInvoices
     * @return Collection<int, array{learner_id: int, learner_name: string, generated: string, collected: string, outstanding: string, overdue: string}>
     */
    protected function learnerSummaries(Collection $startedInvoices, string $search): Collection
    {
        $needle = mb_strtolower($search);

        return Learner::query()
            ->where(function ($query) use ($search): void {
                $query->where('first_names', 'like', '%'.$search.'%')
                    ->orWhere('surname', 'like', '%'.$search.'%');
            })
            ->orderBy('surname')
            ->orderBy('first_names')
            ->get()
            ->filter(function (Learner $learner) use ($needle): bool {
                return str_contains(mb_strtolower($learner->first_names), $needle)
                    || str_contains(mb_strtolower($learner->surname), $needle)
                    || str_contains(mb_strtolower($learner->full_name), $needle);
            })
            ->map(function (Learner $learner) use ($startedInvoices): array {
                $totals = $this->totals($startedInvoices->where('learner_id', $learner->id));

                return [
                    'learner_id' => $learner->id,
                    'learner_name' => $learner->full_name,
                    'generated' => $totals['generated'],
                    'collected' => $totals['collected'],
                    'outstanding' => $totals['outstanding'],
                    'overdue' => $totals['overdue'],
                ];
            })
            ->values();
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     * @return Collection<int, array{invoice_id: int, learner_id: int, learner_name: string, class_name: string, description: string, amount: string, paid: string, due: string, overdue: bool}>
     */
    protected function outstandingRows(Collection $invoices, CarbonImmutable $monthStart, mixed $classId, string $search): Collection
    {
        $monthEnd = $monthStart->endOfMonth();
        $needle = mb_strtolower($search);

        return $invoices
            ->filter(function (Invoice $invoice) use ($monthStart, $monthEnd, $classId, $needle): bool {
                if (LearnerAccount::compare($invoice->amount_due, '0.00') <= 0) {
                    return false;
                }

                if ($invoice->period_start === null || $invoice->period_end === null) {
                    return false;
                }

                if ($invoice->period_start->gt($monthEnd) || $invoice->period_end->lt($monthStart)) {
                    return false;
                }

                if ($classId !== null && (int) $invoice->application?->school_class_id !== (int) $classId) {
                    return false;
                }

                if ($needle === '') {
                    return true;
                }

                $learner = $invoice->learner;

                if ($learner === null) {
                    return false;
                }

                return str_contains(mb_strtolower($learner->first_names), $needle)
                    || str_contains(mb_strtolower($learner->surname), $needle)
                    || str_contains(mb_strtolower($learner->full_name), $needle);
            })
            ->sortBy([
                fn (Invoice $invoice): string => $invoice->learner?->surname ?? '',
                fn (Invoice $invoice): string => $invoice->learner?->first_names ?? '',
                fn (Invoice $invoice): int => $invoice->id,
            ])
            ->values()
            ->map(fn (Invoice $invoice): array => [
                'invoice_id' => $invoice->id,
                'learner_id' => (int) $invoice->learner_id,
                'learner_name' => $invoice->learner?->full_name ?? '',
                'class_name' => $invoice->application?->schoolClass?->name ?? '',
                'description' => $invoice->description,
                'amount' => LearnerAccount::normalize((string) $invoice->amount),
                'paid' => $invoice->amount_paid,
                'due' => $invoice->amount_due,
                'overdue' => $invoice->isOverdue(),
            ]);
    }

    protected function collectionRate(string $collected, string $generated): string
    {
        if (LearnerAccount::compare($generated, '0.00') <= 0) {
            return '0.00';
        }

        return bcmul(bcdiv(LearnerAccount::normalize($collected), LearnerAccount::normalize($generated), 4), '100', 2);
    }
}
