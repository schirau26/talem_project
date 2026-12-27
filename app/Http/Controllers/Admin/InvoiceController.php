<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\PaymentAllocation;
use App\Models\SchoolClass;
use App\Support\LearnerAccount;
use App\Support\TableCollectionSort;
use App\Support\TableSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceController extends Controller
{
    public function index(Request $request): View|StreamedResponse
    {
        $this->authorize('viewAny', Invoice::class);

        $tableSort = TableSort::fromRequest(
            $request,
            ['learner', 'description', 'due', 'amount', 'due_amount', 'status'],
            'due',
        );
        $filteredInvoices = $this->sortInvoices($this->filteredInvoices($request)->get(), $tableSort);

        if ($request->boolean('export')) {
            return $this->csv($filteredInvoices);
        }

        return view('admin.invoices.index', [
            'invoices' => $this->paginate($filteredInvoices, $request),
            'totals' => $this->totals($filteredInvoices),
            'recordCount' => $filteredInvoices->count(),
            'sort' => $tableSort['sort'],
            'direction' => $tableSort['direction'],
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
            'schoolClasses' => SchoolClass::query()->orderBy('sort_order')->get(),
            'learners' => Learner::query()->orderBy('surname')->orderBy('first_names')->get(),
            'statuses' => InvoiceStatus::cases(),
        ]);
    }

    public function show(Request $request, Invoice $invoice): View
    {
        abort_if($invoice->isArchived(), 404);

        $this->authorize('view', $invoice);

        $invoice->load(['learner', 'academicYear', 'application.schoolClass', 'allocations.payment.receivedPaymentMethod']);

        $tableSort = TableSort::fromRequest($request, ['payment', 'amount', 'status'], 'payment');
        $invoice->setRelation('allocations', TableCollectionSort::by(
            $invoice->allocations,
            $tableSort['direction'],
            function (PaymentAllocation $allocation) use ($tableSort): string {
                return match ($tableSort['sort']) {
                    'amount' => (string) $allocation->amount,
                    'status' => (string) ($allocation->payment?->status?->getLabel() ?? ''),
                    default => (string) ($allocation->payment?->paid_on?->toDateString() ?? ''),
                };
            },
        ));

        return view('admin.invoices.show', [
            'invoice' => $invoice,
            'sort' => $tableSort['sort'],
            'direction' => $tableSort['direction'],
        ]);
    }

    /**
     * @return Builder<Invoice>
     */
    protected function filteredInvoices(Request $request): Builder
    {
        return Invoice::query()
            ->active()
            ->with(['learner', 'academicYear', 'application.schoolClass', 'allocations.payment'])
            ->when($request->filled('learner_id'), fn ($query) => $query->where('learner_id', $request->integer('learner_id')))
            ->when($request->filled('student_number'), function ($query) use ($request): void {
                $query->whereHas('learner', fn ($query) => $query->studentNumber($request->string('student_number')->toString()));
            })
            ->when($request->filled('academic_year_id'), fn ($query) => $query->where('academic_year_id', $request->integer('academic_year_id')))
            ->when($request->filled('school_class_id'), function ($query) use ($request): void {
                $query->whereHas('application', fn ($query) => $query->where('school_class_id', $request->integer('school_class_id')));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->boolean('overdue'), fn ($query) => $query->overdue());
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     * @param  array{sort: string, direction: 'asc'|'desc'}  $tableSort
     * @return Collection<int, Invoice>
     */
    protected function sortInvoices(Collection $invoices, array $tableSort): Collection
    {
        return TableCollectionSort::by($invoices, $tableSort['direction'], function (Invoice $invoice) use ($tableSort): string {
            $value = match ($tableSort['sort']) {
                'learner' => trim(($invoice->learner?->surname ?? '').' '.($invoice->learner?->first_names ?? '')),
                'description' => (string) $invoice->description,
                'amount' => (string) $invoice->amount,
                'due_amount' => $invoice->amount_due,
                'status' => trim(($invoice->status?->getLabel() ?? '').($invoice->isOverdue() ? ' Overdue' : '')),
                default => $invoice->due_on?->toDateString() ?? '',
            };

            return $value.'|'.str_pad((string) $invoice->id, 10, '0', STR_PAD_LEFT);
        });
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     * @return array{Amount: string, Due amount: string}
     */
    protected function totals(Collection $invoices): array
    {
        return [
            'Amount' => $invoices->reduce(
                fn (string $carry, Invoice $invoice): string => LearnerAccount::add($carry, (string) $invoice->amount),
                '0.00',
            ),
            'Due amount' => $invoices->reduce(
                fn (string $carry, Invoice $invoice): string => LearnerAccount::add($carry, $invoice->amount_due),
                '0.00',
            ),
        ];
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     * @return LengthAwarePaginator<int, Invoice>
     */
    protected function paginate(Collection $invoices, Request $request): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 15;

        return (new LengthAwarePaginator(
            $invoices->forPage($page, $perPage)->values(),
            $invoices->count(),
            $perPage,
            $page,
            ['path' => $request->url()],
        ))->withQueryString();
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     */
    protected function csv(Collection $invoices): StreamedResponse
    {
        return response()->streamDownload(function () use ($invoices): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['Student number', 'Learner', 'Description', 'Due', 'Amount', 'Due amount', 'Status']);

            foreach ($invoices as $invoice) {
                fputcsv($handle, [
                    $invoice->learner?->student_number ?? '',
                    $invoice->learner?->full_name ?? '',
                    $invoice->description,
                    $invoice->due_on?->toDateString() ?? '',
                    (string) $invoice->amount,
                    $invoice->amount_due,
                    ($invoice->status?->getLabel() ?? '').($invoice->isOverdue() ? ' · Overdue' : ''),
                ]);
            }

            fclose($handle);
        }, 'invoices.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
