<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReceivedPaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Support\LearnerAccount;
use Illuminate\Http\Request;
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

        if ($request->boolean('export')) {
            return $this->csv($report, $rows);
        }

        return view('admin.finance-reports.index', [
            'report' => $report,
            'rows' => $rows,
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
            'schoolClasses' => SchoolClass::query()->orderBy('sort_order')->get(),
            'methods' => ReceivedPaymentMethod::cases(),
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
            ->with(['learner', 'guardian'])
            ->where('status', PaymentStatus::Recorded)
            ->when($request->filled('from'), fn ($query) => $query->whereDate('paid_on', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('paid_on', '<=', $request->date('to')))
            ->when($request->filled('method'), fn ($query) => $query->where('method', $request->string('method')->toString()))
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
                'Learner' => $payment->learner?->full_name ?? '',
                'Guardian' => $payment->guardian?->full_name ?? '',
                'Method' => $payment->method?->getLabel() ?? '',
                'Reference' => $payment->reference ?? '',
                'Amount' => (string) $payment->amount,
            ]);
    }

    /**
     * @return Collection<int, array<string, string>>
     */
    protected function outstandingRows(Request $request, bool $arrearsOnly): Collection
    {
        $learners = Learner::query()
            ->with(['invoices.allocations.payment', 'payments', 'applications.academicYear', 'applications.schoolClass'])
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
                    'Learner' => $learner->full_name,
                    'Invoiced' => LearnerAccount::invoiced($learner),
                    'Paid' => LearnerAccount::paid($learner),
                    'Balance' => $balance,
                    'Arrears' => $arrears,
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
            ->with(['academicYear', 'application.schoolClass', 'allocations.payment'])
            ->where('status', '!=', InvoiceStatus::Cancelled)
            ->when($request->filled('academic_year_id'), fn ($query) => $query->where('academic_year_id', $request->integer('academic_year_id')))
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
            ->where('status', PaymentStatus::Recorded)
            ->when($request->filled('from'), fn ($query) => $query->whereDate('paid_on', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('paid_on', '<=', $request->date('to')))
            ->get();

        return collect(ReceivedPaymentMethod::cases())
            ->map(function (ReceivedPaymentMethod $method) use ($payments): array {
                $total = $payments
                    ->filter(fn (Payment $payment): bool => $payment->method === $method)
                    ->reduce(fn (string $carry, Payment $payment): string => LearnerAccount::add($carry, (string) $payment->amount), '0.00');

                return [
                    'Method' => $method->getLabel(),
                    'Amount' => $total,
                ];
            });
    }

    /**
     * @param  Collection<int, array<string, string>>  $rows
     */
    protected function csv(string $report, Collection $rows): StreamedResponse
    {
        $filename = 'finance-'.$report.'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            $headers = $rows->first() ? array_keys($rows->first()) : ['No records'];
            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, array_values($row));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
