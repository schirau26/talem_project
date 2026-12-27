<?php

namespace App\Support;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\Payment;
use App\Models\ReceivedPaymentMethod;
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
     * @param  array{month?: string|null, academic_year_id?: int|null, school_class_id?: int|null, learner_id?: int|null, student_number?: string|null}  $filters
     * @return array{
     *     month: string,
     *     as_of: CarbonImmutable,
     *     school: array{generated: string, collected: string, outstanding: string, collection_rate: string, outstanding_learners: int, overdue: string, learners_with_arrears: int},
     *     class_summary: array{generated: string, collected: string, outstanding: string, collection_rate: string, outstanding_learners: int, overdue: string, learners_with_arrears: int}|null,
     *     learner_summaries: Collection<int, array{learner_id: int, learner_name: string, generated: string, collected: string, outstanding: string, overdue: string}>,
     *     class_breakdown: Collection<int, array{school_class_id: int|null, class_name: string, generated: string, collected: string, outstanding: string, collection_rate: string}>,
     *     outstanding_rows: Collection<int, array{invoice_id: int, learner_id: int, learner_name: string, class_name: string, description: string, amount: string, paid: string, due: string, overdue: bool}>,
     *     this_month: array{expected: string, collected_on_bills: string, still_due: string, cash_received: string},
     *     risk: array{unpaid: int, partial: int, paid: int, ageing: array{days_1_30: string, days_31_60: string, days_61_90: string, days_90_plus: string}},
     *     mix: array{cash: string, eft: string, card: string, monthly: string, full_term: string, methods: list<array{id: int|null, name: string, amount: string}>},
     *     forecast: array{future_billed: string, remaining_expected: string, year_end_cash_estimate: string, run_rate_guide: string},
     *     charts: array{
     *         billed_vs_collected: array{labels: list<string>, billed: list<float>, collected: list<float>},
     *         collection_rate: array{labels: list<string>, rates: list<float>},
     *         outstanding_by_class: array{labels: list<string>, amounts: list<float>},
     *         payment_methods: array{labels: list<string>, amounts: list<float>},
     *         arrears_ageing: array{labels: list<string>, amounts: list<float>},
     *         invoice_status: array{labels: list<string>, counts: list<int>}
     *     }
     * }
     */
    public function build(array $filters): array
    {
        $month = filled($filters['month'] ?? null) ? (string) $filters['month'] : now()->format('Y-m');
        $monthStart = CarbonImmutable::createFromFormat('Y-m-d', $month.'-01')->startOfDay();
        $asOf = $this->asOfDate($monthStart);
        $yearInvoices = $this->yearInvoices($filters);
        $startedInvoices = $yearInvoices->filter(
            fn (Invoice $invoice): bool => $invoice->period_start !== null && $invoice->period_start->lte($asOf),
        )->values();
        $payments = $this->recordedPayments($filters);

        $classId = $filters['school_class_id'] ?? null;
        $learnerId = $filters['learner_id'] ?? null;
        $studentNumber = filled($filters['student_number'] ?? null) ? (string) $filters['student_number'] : null;

        if ($learnerId === null && $studentNumber !== null) {
            $matchedLearnerIds = Learner::query()->studentNumber($studentNumber)->pluck('id');
            $learnerId = $matchedLearnerIds->count() === 1 ? (int) $matchedLearnerIds->first() : null;
        }

        $classInvoices = $classId === null
            ? collect()
            : $startedInvoices->filter(
                fn (Invoice $invoice): bool => (int) $invoice->application?->school_class_id === (int) $classId,
            );

        $learnerSummaries = $learnerId === null
            ? collect()
            : $this->learnerSummaries($startedInvoices, (int) $learnerId);

        $school = $this->totals($startedInvoices);
        $classBreakdown = $this->classBreakdown($startedInvoices);
        $thisMonth = $this->thisMonthTotals($yearInvoices, $payments, $monthStart);
        $risk = $this->riskTotals($startedInvoices);
        $mix = $this->paymentMix($startedInvoices, $payments, $monthStart);
        $forecast = $this->forecast($yearInvoices, $school, $payments, $asOf, $monthStart);

        return [
            'month' => $month,
            'as_of' => $asOf,
            'school' => $school,
            'class_summary' => $classId === null ? null : $this->totals($classInvoices),
            'learner_summaries' => $learnerSummaries,
            'class_breakdown' => $classBreakdown,
            'outstanding_rows' => $this->outstandingRows($startedInvoices, $monthStart, $classId, $learnerId, $studentNumber),
            'this_month' => $thisMonth,
            'risk' => $risk,
            'mix' => $mix,
            'forecast' => $forecast,
            'charts' => $this->charts($yearInvoices, $classBreakdown, $mix, $risk),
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
    protected function yearInvoices(array $filters): Collection
    {
        return Invoice::query()
            ->active()
            ->with(['learner', 'application.schoolClass', 'application.financialAgreement', 'allocations.payment'])
            ->notCancelled()
            ->when(
                filled($filters['academic_year_id'] ?? null),
                fn ($query) => $query->where('academic_year_id', $filters['academic_year_id']),
            )
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array{academic_year_id?: int|null}  $filters
     * @return Collection<int, Payment>
     */
    protected function recordedPayments(array $filters): Collection
    {
        return Payment::query()
            ->active()
            ->with('receivedPaymentMethod')
            ->where('status', PaymentStatus::Recorded)
            ->when(
                filled($filters['academic_year_id'] ?? null),
                fn ($query) => $query->whereHas(
                    'learner.applications',
                    fn ($applicationQuery) => $applicationQuery->where('academic_year_id', $filters['academic_year_id']),
                ),
            )
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     * @return array{generated: string, collected: string, outstanding: string, collection_rate: string, outstanding_learners: int, overdue: string, learners_with_arrears: int}
     */
    protected function totals(Collection $invoices): array
    {
        $generated = '0.00';
        $collected = '0.00';
        $overdue = '0.00';
        $outstandingLearnerIds = [];
        $arrearsLearnerIds = [];

        foreach ($invoices as $invoice) {
            $generated = LearnerAccount::add($generated, (string) $invoice->amount);
            $collected = LearnerAccount::add($collected, $invoice->amount_paid);

            if ($invoice->isOverdue()) {
                $overdue = LearnerAccount::add($overdue, $invoice->amount_due);
                $arrearsLearnerIds[$invoice->learner_id] = true;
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
            'learners_with_arrears' => count($arrearsLearnerIds),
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
                    'school_class_id' => $first->application?->school_class_id,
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
    protected function learnerSummaries(Collection $startedInvoices, int $learnerId): Collection
    {
        $learner = Learner::query()->find($learnerId);

        if ($learner === null) {
            return collect();
        }

        $totals = $this->totals($startedInvoices->where('learner_id', $learner->id));

        return collect([
            [
                'learner_id' => $learner->id,
                'learner_name' => $learner->filterLabel(),
                'generated' => $totals['generated'],
                'collected' => $totals['collected'],
                'outstanding' => $totals['outstanding'],
                'overdue' => $totals['overdue'],
            ],
        ]);
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     * @return Collection<int, array{invoice_id: int, learner_id: int, learner_name: string, class_name: string, description: string, amount: string, paid: string, due: string, overdue: bool}>
     */
    protected function outstandingRows(Collection $invoices, CarbonImmutable $monthStart, mixed $classId, mixed $learnerId, ?string $studentNumber = null): Collection
    {
        $monthEnd = $monthStart->endOfMonth();

        return $invoices
            ->filter(function (Invoice $invoice) use ($monthStart, $monthEnd, $classId, $learnerId, $studentNumber): bool {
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

                if ($learnerId !== null && (int) $invoice->learner_id !== (int) $learnerId) {
                    return false;
                }

                if ($studentNumber !== null && ! str_contains((string) $invoice->learner?->student_number, $studentNumber)) {
                    return false;
                }

                return true;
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
                'learner_name' => $invoice->learner?->filterLabel() ?? '',
                'class_name' => $invoice->application?->schoolClass?->name ?? '',
                'description' => $invoice->description,
                'amount' => LearnerAccount::normalize((string) $invoice->amount),
                'paid' => $invoice->amount_paid,
                'due' => $invoice->amount_due,
                'overdue' => $invoice->isOverdue(),
            ]);
    }

    /**
     * @param  Collection<int, Invoice>  $yearInvoices
     * @param  Collection<int, Payment>  $payments
     * @return array{expected: string, collected_on_bills: string, still_due: string, cash_received: string}
     */
    protected function thisMonthTotals(Collection $yearInvoices, Collection $payments, CarbonImmutable $monthStart): array
    {
        $monthInvoices = $this->invoicesOverlappingMonth($yearInvoices, $monthStart);
        $expected = '0.00';
        $collectedOnBills = '0.00';
        $stillDue = '0.00';

        foreach ($monthInvoices as $invoice) {
            $expected = LearnerAccount::add($expected, (string) $invoice->amount);
            $collectedOnBills = LearnerAccount::add($collectedOnBills, $invoice->amount_paid);
            $stillDue = LearnerAccount::add($stillDue, $invoice->amount_due);
        }

        return [
            'expected' => $expected,
            'collected_on_bills' => $collectedOnBills,
            'still_due' => $stillDue,
            'cash_received' => $this->cashReceivedInMonth($payments, $monthStart),
        ];
    }

    /**
     * @param  Collection<int, Invoice>  $startedInvoices
     * @return array{unpaid: int, partial: int, paid: int, ageing: array{days_1_30: string, days_31_60: string, days_61_90: string, days_90_plus: string}}
     */
    protected function riskTotals(Collection $startedInvoices): array
    {
        $ageing = [
            'days_1_30' => '0.00',
            'days_31_60' => '0.00',
            'days_61_90' => '0.00',
            'days_90_plus' => '0.00',
        ];
        $today = CarbonImmutable::today();

        foreach ($startedInvoices as $invoice) {
            if (! $invoice->isOverdue() || LearnerAccount::compare($invoice->amount_due, '0.00') <= 0) {
                continue;
            }

            $daysOverdue = $invoice->due_on === null ? 0 : $invoice->due_on->diffInDays($today);

            $bucket = match (true) {
                $daysOverdue <= 30 => 'days_1_30',
                $daysOverdue <= 60 => 'days_31_60',
                $daysOverdue <= 90 => 'days_61_90',
                default => 'days_90_plus',
            };

            $ageing[$bucket] = LearnerAccount::add($ageing[$bucket], $invoice->amount_due);
        }

        return [
            'unpaid' => $startedInvoices->where('status', InvoiceStatus::Unpaid)->count(),
            'partial' => $startedInvoices->where('status', InvoiceStatus::Partial)->count(),
            'paid' => $startedInvoices->where('status', InvoiceStatus::Paid)->count(),
            'ageing' => $ageing,
        ];
    }

    /**
     * @param  Collection<int, Invoice>  $startedInvoices
     * @param  Collection<int, Payment>  $payments
     * @return array{cash: string, eft: string, card: string, monthly: string, full_term: string, methods: list<array{id: int|null, name: string, amount: string}>}
     */
    protected function paymentMix(Collection $startedInvoices, Collection $payments, CarbonImmutable $monthStart): array
    {
        $monthEnd = $monthStart->endOfMonth();
        $methodRows = ReceivedPaymentMethod::query()->ordered()->get();

        if ($methodRows->isEmpty()) {
            $methodRows = collect([
                new ReceivedPaymentMethod(['name' => 'Cash', 'sort_order' => 1]),
                new ReceivedPaymentMethod(['name' => 'EFT', 'sort_order' => 2]),
                new ReceivedPaymentMethod(['name' => 'Card', 'sort_order' => 3]),
            ]);
        }

        $totals = [];

        foreach ($methodRows as $method) {
            $totals[$this->paymentMixKey($method)] = '0.00';
        }

        foreach ($payments as $payment) {
            if ($payment->paid_on === null || $payment->paid_on->lt($monthStart) || $payment->paid_on->gt($monthEnd)) {
                continue;
            }

            $method = $payment->receivedPaymentMethod;
            $key = $method !== null ? $this->paymentMixKey($method) : 'payment:'.$payment->payment_method_id;
            $amount = LearnerAccount::normalize((string) $payment->amount);

            if (! array_key_exists($key, $totals)) {
                $totals[$key] = '0.00';
                $methodRows->push($method ?? new ReceivedPaymentMethod([
                    'name' => $payment->methodLabel() ?: 'Unknown',
                ]));
            }

            $totals[$key] = LearnerAccount::add($totals[$key], $amount);
        }

        $methods = $methodRows
            ->unique(fn (ReceivedPaymentMethod $method): string => $this->paymentMixKey($method))
            ->map(fn (ReceivedPaymentMethod $method): array => [
                'id' => $method->id,
                'name' => $method->name,
                'amount' => $totals[$this->paymentMixKey($method)] ?? '0.00',
            ])
            ->values()
            ->all();

        $monthly = '0.00';
        $fullTerm = '0.00';

        foreach ($startedInvoices as $invoice) {
            $method = $invoice->application?->financialAgreement?->payment_method;
            $amount = LearnerAccount::normalize((string) $invoice->amount);

            if ($method === PaymentMethod::Monthly) {
                $monthly = LearnerAccount::add($monthly, $amount);
            }

            if ($method === PaymentMethod::FullTerm) {
                $fullTerm = LearnerAccount::add($fullTerm, $amount);
            }
        }

        $amountByName = collect($methods)->mapWithKeys(
            fn (array $method): array => [$method['name'] => $method['amount']],
        );

        return [
            'cash' => $amountByName['Cash'] ?? '0.00',
            'eft' => $amountByName['EFT'] ?? '0.00',
            'card' => $amountByName['Card'] ?? '0.00',
            'monthly' => $monthly,
            'full_term' => $fullTerm,
            'methods' => $methods,
        ];
    }

    /**
     * Key overview totals by method ID, or by name for unsaved fallback rows.
     */
    protected function paymentMixKey(ReceivedPaymentMethod $method): string
    {
        return $method->id !== null ? 'id:'.$method->id : 'name:'.$method->name;
    }

    /**
     * @param  Collection<int, Invoice>  $yearInvoices
     * @param  array{generated: string, collected: string, outstanding: string, collection_rate: string, outstanding_learners: int, overdue: string, learners_with_arrears: int}  $school
     * @param  Collection<int, Payment>  $payments
     * @return array{future_billed: string, remaining_expected: string, year_end_cash_estimate: string, run_rate_guide: string}
     */
    protected function forecast(Collection $yearInvoices, array $school, Collection $payments, CarbonImmutable $asOf, CarbonImmutable $monthStart): array
    {
        $futureBilled = '0.00';

        foreach ($yearInvoices as $invoice) {
            if ($invoice->period_start !== null && $invoice->period_start->gt($asOf)) {
                $futureBilled = LearnerAccount::add($futureBilled, (string) $invoice->amount);
            }
        }

        $remainingExpected = LearnerAccount::add($school['outstanding'], $futureBilled);
        $rateFraction = bcdiv(LearnerAccount::normalize($school['collection_rate']), '100', 4);
        $expectedFromRemaining = bcmul($remainingExpected, $rateFraction, 2);

        return [
            'future_billed' => $futureBilled,
            'remaining_expected' => $remainingExpected,
            'year_end_cash_estimate' => LearnerAccount::add($school['collected'], $expectedFromRemaining),
            'run_rate_guide' => $this->runRateGuide($payments, $monthStart),
        ];
    }

    /**
     * @param  Collection<int, Invoice>  $yearInvoices
     * @param  Collection<int, array{school_class_id: int|null, class_name: string, generated: string, collected: string, outstanding: string, collection_rate: string}>  $classBreakdown
     * @param  array{cash: string, eft: string, card: string, monthly: string, full_term: string}  $mix
     * @param  array{unpaid: int, partial: int, paid: int, ageing: array{days_1_30: string, days_31_60: string, days_61_90: string, days_90_plus: string}}  $risk
     * @return array{
     *     billed_vs_collected: array{labels: list<string>, billed: list<float>, collected: list<float>},
     *     collection_rate: array{labels: list<string>, rates: list<float>},
     *     outstanding_by_class: array{labels: list<string>, amounts: list<float>},
     *     payment_methods: array{labels: list<string>, amounts: list<float>},
     *     arrears_ageing: array{labels: list<string>, amounts: list<float>},
     *     invoice_status: array{labels: list<string>, counts: list<int>}
     * }
     */
    protected function charts(Collection $yearInvoices, Collection $classBreakdown, array $mix, array $risk): array
    {
        $monthly = $yearInvoices
            ->filter(fn (Invoice $invoice): bool => $invoice->period_start !== null)
            ->groupBy(fn (Invoice $invoice): string => $invoice->period_start->format('Y-m'))
            ->sortKeys();

        $labels = [];
        $billed = [];
        $collected = [];
        $rates = [];

        foreach ($monthly as $month => $group) {
            $totals = $this->totals($group);
            $labels[] = CarbonImmutable::createFromFormat('Y-m-d', $month.'-01')->format('M Y');
            $billed[] = (float) $totals['generated'];
            $collected[] = (float) $totals['collected'];
            $rates[] = (float) $totals['collection_rate'];
        }

        return [
            'billed_vs_collected' => [
                'labels' => $labels,
                'billed' => $billed,
                'collected' => $collected,
            ],
            'collection_rate' => [
                'labels' => $labels,
                'rates' => $rates,
            ],
            'outstanding_by_class' => [
                'labels' => $classBreakdown->pluck('class_name')->all(),
                'amounts' => $classBreakdown->map(fn (array $row): float => (float) $row['outstanding'])->all(),
            ],
            'payment_methods' => [
                'labels' => collect($mix['methods'] ?? [])->pluck('name')->all(),
                'amounts' => collect($mix['methods'] ?? [])->map(fn (array $method): float => (float) $method['amount'])->all(),
            ],
            'arrears_ageing' => [
                'labels' => ['1-30 days', '31-60 days', '61-90 days', '90+ days'],
                'amounts' => [
                    (float) $risk['ageing']['days_1_30'],
                    (float) $risk['ageing']['days_31_60'],
                    (float) $risk['ageing']['days_61_90'],
                    (float) $risk['ageing']['days_90_plus'],
                ],
            ],
            'invoice_status' => [
                'labels' => ['Unpaid', 'Partial', 'Paid'],
                'counts' => [$risk['unpaid'], $risk['partial'], $risk['paid']],
            ],
        ];
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     * @return Collection<int, Invoice>
     */
    protected function invoicesOverlappingMonth(Collection $invoices, CarbonImmutable $monthStart): Collection
    {
        $monthEnd = $monthStart->endOfMonth();

        return $invoices
            ->filter(function (Invoice $invoice) use ($monthStart, $monthEnd): bool {
                if ($invoice->period_start === null || $invoice->period_end === null) {
                    return false;
                }

                return $invoice->period_start->lte($monthEnd) && $invoice->period_end->gte($monthStart);
            })
            ->values();
    }

    /**
     * @param  Collection<int, Payment>  $payments
     */
    protected function cashReceivedInMonth(Collection $payments, CarbonImmutable $monthStart): string
    {
        $monthEnd = $monthStart->endOfMonth();
        $total = '0.00';

        foreach ($payments as $payment) {
            if ($payment->paid_on === null || $payment->paid_on->lt($monthStart) || $payment->paid_on->gt($monthEnd)) {
                continue;
            }

            $total = LearnerAccount::add($total, (string) $payment->amount);
        }

        return $total;
    }

    /**
     * Average recorded collections over the selected month and the two months before it.
     *
     * @param  Collection<int, Payment>  $payments
     */
    protected function runRateGuide(Collection $payments, CarbonImmutable $monthStart): string
    {
        $windowStart = $monthStart->subMonths(2)->startOfMonth();
        $windowEnd = $monthStart->endOfMonth();
        $total = '0.00';

        foreach ($payments as $payment) {
            if ($payment->paid_on === null || $payment->paid_on->lt($windowStart) || $payment->paid_on->gt($windowEnd)) {
                continue;
            }

            $total = LearnerAccount::add($total, (string) $payment->amount);
        }

        return bcdiv($total, '3', 2);
    }

    protected function collectionRate(string $collected, string $generated): string
    {
        if (LearnerAccount::compare($generated, '0.00') <= 0) {
            return '0.00';
        }

        return bcmul(bcdiv(LearnerAccount::normalize($collected), LearnerAccount::normalize($generated), 4), '100', 2);
    }
}
