<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\Payment;
use App\Models\ReceivedPaymentMethod;
use App\Models\SchoolClass;
use App\Support\LearnerAccount;
use App\Support\TableCollectionSort;
use App\Support\TableSort;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceReportController extends Controller
{
    public function index(Request $request): View|StreamedResponse
    {
        $this->authorize('viewAny', Payment::class);

        $report = $request->string('report')->toString() ?: 'collections';
        $rows = $this->rows($request, $report);
        $headings = $this->displayHeadings($rows);
        $tableSort = TableSort::fromRequest($request, $headings, $headings[0] ?? '');
        $rows = $this->sortRows($rows, $tableSort);
        $totals = $this->totals($rows);
        $recordCount = $rows->count();

        if ($request->boolean('export')) {
            return $this->csv($report, $rows, $totals);
        }

        return view('admin.finance-reports.index', [
            'report' => $report,
            'rows' => $this->paginate($rows, $request),
            'totals' => $totals,
            'recordCount' => $recordCount,
            'sort' => $request->filled('sort') ? $tableSort['sort'] : '',
            'direction' => $tableSort['direction'],
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
            'schoolClasses' => SchoolClass::query()->orderBy('sort_order')->get(),
            'learners' => Learner::query()->orderBy('surname')->orderBy('first_names')->get(),
            'methods' => ReceivedPaymentMethod::query()->ordered()->get(),
        ]);
    }

    /**
     * @return Collection<int, array<string, string>>
     */
    protected function rows(Request $request, string $report): Collection
    {
        return match ($report) {
            'outstanding' => $this->outstandingRows($request, false),
            'arrears' => $this->outstandingRows($request, true),
            'income' => $this->incomeRows($request),
            'methods' => $this->methodRows($request),
            default => $this->collectionRows($request),
        };
    }

    /**
     * @return Collection<int, array<string, string>>
     */
    protected function collectionRows(Request $request): Collection
    {
        return Payment::query()
            ->active()
            ->with(['learner', 'guardian', 'receivedPaymentMethod'])
            ->where('status', PaymentStatus::Recorded)
            ->when($request->filled('from'), fn ($query) => $query->whereDate('paid_on', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('paid_on', '<=', $request->date('to')))
            ->when($request->filled('method'), fn ($query) => $query->where('payment_method_id', $request->integer('method')))
            ->when($request->filled('learner_id'), fn ($query) => $query->where('learner_id', $request->integer('learner_id')))
            ->when($request->filled('student_number'), function ($query) use ($request): void {
                $query->whereHas('learner', fn ($query) => $query->studentNumber($request->string('student_number')->toString()));
            })
            ->when($request->filled('academic_year_id') || $request->filled('school_class_id'), function ($query) use ($request): void {
                $query->whereHas('learner.applications', function ($query) use ($request): void {
                    $query->when($request->filled('academic_year_id'), fn ($query) => $query->where('academic_year_id', $request->integer('academic_year_id')))
                        ->when($request->filled('school_class_id'), fn ($query) => $query->where('school_class_id', $request->integer('school_class_id')));
                });
            })
            ->orderBy('paid_on')
            ->orderBy('id')
            ->get()
            ->map(fn (Payment $payment): array => [
                'Date' => $payment->paid_on?->toDateString() ?? '',
                'Student number' => $payment->learner?->student_number ?? '',
                'Learner' => $payment->learner?->filterLabel() ?? '',
                'Guardian' => $payment->guardian?->full_name ?? '',
                'Method' => $payment->methodLabel(),
                'Reference' => $payment->reference ?? '',
                'Amount' => (string) $payment->amount,
                '_href' => route('admin.payments.show', $payment),
            ]);
    }

    /**
     * @return Collection<int, array<string, string>>
     */
    protected function outstandingRows(Request $request, bool $arrearsOnly): Collection
    {
        $learners = Learner::query()
            ->with(['invoices.allocations.payment', 'payments', 'applications.academicYear', 'applications.schoolClass'])
            ->when($request->filled('learner_id'), fn ($query) => $query->where('id', $request->integer('learner_id')))
            ->when($request->filled('student_number'), fn ($query) => $query->studentNumber($request->string('student_number')->toString()))
            ->when($request->filled('academic_year_id') || $request->filled('school_class_id'), function ($query) use ($request): void {
                $query->whereHas('applications', function ($query) use ($request): void {
                    $query->when($request->filled('academic_year_id'), fn ($query) => $query->where('academic_year_id', $request->integer('academic_year_id')))
                        ->when($request->filled('school_class_id'), fn ($query) => $query->where('school_class_id', $request->integer('school_class_id')));
                });
            })
            ->orderBy('surname')
            ->orderBy('first_names')
            ->get();

        return $learners
            ->map(function (Learner $learner) use ($arrearsOnly): ?array {
                $balance = LearnerAccount::balance($learner);
                $arrears = LearnerAccount::arrears($learner);
                $amount = $arrearsOnly ? $arrears : $balance;

                if (LearnerAccount::compare($amount, '0.00') <= 0) {
                    return null;
                }

                return [
                    'Student number' => $learner->student_number ?? '',
                    'Learner' => $learner->filterLabel(),
                    'Invoiced' => LearnerAccount::invoiced($learner),
                    'Paid' => LearnerAccount::paid($learner),
                    'Balance' => $balance,
                    'Arrears' => $arrears,
                    '_href' => route('admin.learners.show', $learner),
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * @return Collection<int, array<string, string>>
     */
    protected function incomeRows(Request $request): Collection
    {
        $invoices = Invoice::query()
            ->active()
            ->with(['academicYear', 'application.schoolClass', 'allocations.payment'])
            ->where('status', '!=', InvoiceStatus::Cancelled)
            ->when($request->filled('academic_year_id'), fn ($query) => $query->where('academic_year_id', $request->integer('academic_year_id')))
            ->when($request->filled('learner_id'), fn ($query) => $query->where('learner_id', $request->integer('learner_id')))
            ->when($request->filled('student_number'), function ($query) use ($request): void {
                $query->whereHas('learner', fn ($query) => $query->studentNumber($request->string('student_number')->toString()));
            })
            ->when($request->filled('school_class_id'), function ($query) use ($request): void {
                $query->whereHas('application', fn ($query) => $query->where('school_class_id', $request->integer('school_class_id')));
            })
            ->get();

        return $invoices
            ->groupBy(fn (Invoice $invoice): string => ($invoice->academicYear?->name ?? 'Unknown').'|'.($invoice->application?->schoolClass?->name ?? 'Unknown'))
            ->map(function (Collection $group): array {
                /** @var Invoice $first */
                $first = $group->first();
                $invoiced = $group->reduce(fn (string $carry, Invoice $invoice): string => LearnerAccount::add($carry, (string) $invoice->amount), '0.00');
                $paid = $group->reduce(fn (string $carry, Invoice $invoice): string => LearnerAccount::add($carry, $invoice->amount_paid), '0.00');

                return [
                    'Year' => $first->academicYear?->name ?? '',
                    'Class' => $first->application?->schoolClass?->name ?? '',
                    'Invoiced' => $invoiced,
                    'Paid' => $paid,
                    'Outstanding' => LearnerAccount::subtract($invoiced, $paid),
                    '_href' => route('admin.invoices.index', array_filter([
                        'academic_year_id' => $first->academic_year_id,
                        'school_class_id' => $first->application?->school_class_id,
                    ])),
                ];
            })
            ->values();
    }

    /**
     * @return Collection<int, array<string, string>>
     */
    protected function methodRows(Request $request): Collection
    {
        $payments = Payment::query()
            ->active()
            ->where('status', PaymentStatus::Recorded)
            ->when($request->filled('from'), fn ($query) => $query->whereDate('paid_on', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('paid_on', '<=', $request->date('to')))
            ->when($request->filled('learner_id'), fn ($query) => $query->where('learner_id', $request->integer('learner_id')))
            ->when($request->filled('student_number'), function ($query) use ($request): void {
                $query->whereHas('learner', fn ($query) => $query->studentNumber($request->string('student_number')->toString()));
            })
            ->get();

        return ReceivedPaymentMethod::query()
            ->ordered()
            ->get()
            ->map(function (ReceivedPaymentMethod $method) use ($payments): array {
                $total = $payments
                    ->filter(fn (Payment $payment): bool => (int) $payment->payment_method_id === (int) $method->id)
                    ->reduce(fn (string $carry, Payment $payment): string => LearnerAccount::add($carry, (string) $payment->amount), '0.00');

                return [
                    'Method' => $method->name,
                    'Amount' => $total,
                    '_href' => route('admin.payments.index', ['method' => $method->id]),
                ];
            });
    }

    /**
     * Sum money columns that exist on the current report rows.
     *
     * @param  Collection<int, array<string, string>>  $rows
     * @return array<string, string>
     */
    protected function totals(Collection $rows): array
    {
        $moneyColumns = ['Amount', 'Invoiced', 'Paid', 'Balance', 'Arrears', 'Outstanding'];
        $totals = [];

        foreach ($moneyColumns as $column) {
            if (! $rows->contains(fn (array $row): bool => array_key_exists($column, $row))) {
                continue;
            }

            $totals[$column] = $rows->reduce(
                fn (string $carry, array $row): string => LearnerAccount::add($carry, $row[$column] ?? '0.00'),
                '0.00',
            );
        }

        return $totals;
    }

    /**
     * @param  Collection<int, array<string, string>>  $rows
     * @param  array{sort: string, direction: 'asc'|'desc'}  $tableSort
     * @return Collection<int, array<string, string>>
     */
    protected function sortRows(Collection $rows, array $tableSort): Collection
    {
        if ($tableSort['sort'] === '' || ! request()->filled('sort')) {
            return $rows->values();
        }

        return TableCollectionSort::by($rows, $tableSort['direction'], function (array $row) use ($tableSort): string {
            return (string) ($row[$tableSort['sort']] ?? '');
        });
    }

    /**
     * @param  Collection<int, array<string, string>>  $rows
     * @return LengthAwarePaginator<int, array<string, string>>
     */
    protected function paginate(Collection $rows, Request $request): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 15;

        return (new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url()],
        ))->withQueryString();
    }

    /**
     * @param  Collection<int, array<string, string>>  $rows
     * @param  array<string, string>  $totals
     */
    protected function csv(string $report, Collection $rows, array $totals): StreamedResponse
    {
        $filename = 'finance-'.$report.'.csv';

        return response()->streamDownload(function () use ($rows, $totals): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            $headers = $this->displayHeadings($rows) ?: ['No records'];
            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, array_values($this->displayRow($row)));
            }

            if ($rows->isNotEmpty()) {
                fputcsv($handle, $this->csvTotalRow($headers, $totals));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * @param  list<string>  $headers
     * @param  array<string, string>  $totals
     * @return list<string>
     */
    protected function csvTotalRow(array $headers, array $totals): array
    {
        $totalRow = [];

        foreach ($headers as $index => $heading) {
            if ($index === 0) {
                $totalRow[] = 'Total';

                continue;
            }

            $totalRow[] = $totals[$heading] ?? '';
        }

        return $totalRow;
    }

    /**
     * Visible report columns, without the hidden row link.
     *
     * @param  Collection<int, array<string, string>>  $rows
     * @return list<string>
     */
    protected function displayHeadings(Collection $rows): array
    {
        if ($rows->isEmpty()) {
            return [];
        }

        return array_values(array_diff(array_keys($rows->first()), ['_href']));
    }

    /**
     * @param  array<string, string>  $row
     * @return array<string, string>
     */
    protected function displayRow(array $row): array
    {
        unset($row['_href']);

        return $row;
    }
}
