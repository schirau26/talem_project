<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\LearnerEnrolmentItem;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\ReceivedPaymentMethod;
use App\Models\SchoolClass;
use App\Support\TableCollectionSort;
use App\Support\TableSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ArchiveController extends Controller
{
    public function applications(Request $request): View
    {
        $this->authorize('viewAny', Application::class);

        $applications = Application::query()
            ->archived()
            ->with(['learner', 'academicYear', 'schoolClass', 'financialAgreement'])
            ->when($request->filled('learner_id'), fn (Builder $query) => $query->where('learner_id', $request->integer('learner_id')))
            ->when($request->filled('student_number'), function (Builder $query) use ($request): void {
                $query->whereHas('learner', fn (Builder $query) => $query->studentNumber($request->string('student_number')->toString()));
            })
            ->when($request->filled('application_number'), fn (Builder $query) => $query->where('application_number', 'like', '%'.$request->string('application_number')->toString().'%'))
            ->when($request->filled('academic_year_id'), fn (Builder $query) => $query->where('academic_year_id', $request->integer('academic_year_id')))
            ->when($request->filled('school_class_id'), fn (Builder $query) => $query->where('school_class_id', $request->integer('school_class_id')))
            ->latest('archived_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.archives.applications', [
            'applications' => $applications,
            'learnerOptions' => Learner::query()->orderBy('surname')->orderBy('first_names')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
            'schoolClasses' => SchoolClass::query()->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function showApplication(Application $application): View
    {
        abort_unless($application->isArchived(), 404);

        $this->authorize('view', $application);

        $application->load([
            'learner.guardians',
            'academicYear',
            'schoolClass',
            'financialAgreement',
            'signedByGuardian',
        ]);

        return view('admin.applications.show', [
            'application' => $application,
        ]);
    }

    public function invoices(Request $request): View
    {
        $this->authorize('viewAny', Invoice::class);

        $invoices = Invoice::query()
            ->archived()
            ->with(['learner', 'academicYear', 'application.schoolClass'])
            ->when($request->filled('learner_id'), fn (Builder $query) => $query->where('learner_id', $request->integer('learner_id')))
            ->when($request->filled('student_number'), function (Builder $query) use ($request): void {
                $query->whereHas('learner', fn (Builder $query) => $query->studentNumber($request->string('student_number')->toString()));
            })
            ->when($request->filled('academic_year_id'), fn (Builder $query) => $query->where('academic_year_id', $request->integer('academic_year_id')))
            ->when($request->filled('school_class_id'), function (Builder $query) use ($request): void {
                $query->whereHas('application', fn (Builder $query) => $query->where('school_class_id', $request->integer('school_class_id')));
            })
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->string('status')->toString()))
            ->latest('archived_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.archives.invoices', [
            'invoices' => $invoices,
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
            'schoolClasses' => SchoolClass::query()->orderBy('sort_order')->get(),
            'learners' => Learner::query()->orderBy('surname')->orderBy('first_names')->get(),
            'statuses' => InvoiceStatus::cases(),
        ]);
    }

    public function showInvoice(Request $request, Invoice $invoice): View
    {
        abort_unless($invoice->isArchived(), 404);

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

    public function payments(Request $request): View
    {
        $this->authorize('viewAny', Payment::class);

        $payments = Payment::query()
            ->archived()
            ->with(['learner', 'receivedPaymentMethod'])
            ->when($request->filled('learner_id'), fn (Builder $query) => $query->where('learner_id', $request->integer('learner_id')))
            ->when($request->filled('student_number'), function (Builder $query) use ($request): void {
                $query->whereHas('learner', fn (Builder $query) => $query->studentNumber($request->string('student_number')->toString()));
            })
            ->when($request->filled('method'), fn (Builder $query) => $query->where('payment_method_id', $request->integer('method')))
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->string('status')->toString()))
            ->latest('archived_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.archives.payments', [
            'payments' => $payments,
            'learners' => Learner::query()->orderBy('surname')->orderBy('first_names')->get(),
            'methods' => ReceivedPaymentMethod::query()->ordered()->get(),
            'statuses' => PaymentStatus::cases(),
        ]);
    }

    public function showPayment(Request $request, Payment $payment): View
    {
        abort_unless($payment->isArchived(), 404);

        $this->authorize('view', $payment);

        $payment->load(['learner', 'guardian', 'receivedBy', 'receivedPaymentMethod', 'allocations.invoice']);

        $tableSort = TableSort::fromRequest($request, ['invoice', 'amount'], 'invoice');
        $payment->setRelation('allocations', TableCollectionSort::by(
            $payment->allocations,
            $tableSort['direction'],
            function (PaymentAllocation $allocation) use ($tableSort): string {
                return match ($tableSort['sort']) {
                    'amount' => (string) $allocation->amount,
                    default => (string) ($allocation->invoice?->description ?? ''),
                };
            },
        ));

        return view('admin.payments.show', [
            'payment' => $payment,
            'sort' => $tableSort['sort'],
            'direction' => $tableSort['direction'],
        ]);
    }

    public function documents(Request $request): View
    {
        $this->authorize('viewAny', Application::class);

        $applications = Application::query()
            ->archived()
            ->with(['learner', 'academicYear', 'schoolClass'])
            ->where(function (Builder $query): void {
                $query->whereNotNull('application_form_path')
                    ->orWhereNotNull('financial_agreement_path')
                    ->orWhereNotNull('parent_id_document_path')
                    ->orWhereNotNull('birth_certificate_path');
            })
            ->when($request->filled('learner_id'), fn (Builder $query) => $query->where('learner_id', $request->integer('learner_id')))
            ->when($request->filled('student_number'), function (Builder $query) use ($request): void {
                $query->whereHas('learner', fn (Builder $query) => $query->studentNumber($request->string('student_number')->toString()));
            })
            ->latest('archived_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.archives.documents', [
            'applications' => $applications,
            'learnerOptions' => Learner::query()->orderBy('surname')->orderBy('first_names')->get(),
        ]);
    }

    public function schoolLists(Request $request): View
    {
        $this->authorize('viewAny', LearnerEnrolmentItem::class);

        $search = trim($request->string('search')->toString());

        $applications = Application::query()
            ->archived()
            ->with(['learner', 'academicYear', 'schoolClass', 'learnerEnrolmentItems.enrolmentItem'])
            ->when($request->filled('academic_year_id'), fn (Builder $query) => $query->where('academic_year_id', $request->integer('academic_year_id')))
            ->when($request->filled('school_class_id'), fn (Builder $query) => $query->where('school_class_id', $request->integer('school_class_id')))
            ->when($request->filled('learner_id'), fn (Builder $query) => $query->where('learner_id', $request->integer('learner_id')))
            ->when($request->filled('student_number'), function (Builder $query) use ($request): void {
                $query->whereHas('learner', fn (Builder $query) => $query->studentNumber($request->string('student_number')->toString()));
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->whereHas('learner', function (Builder $query) use ($search): void {
                    $query->where('first_names', 'like', '%'.$search.'%')
                        ->orWhere('surname', 'like', '%'.$search.'%')
                        ->orWhere('student_number', 'like', '%'.$search.'%');
                });
            })
            ->latest('archived_at')
            ->get();

        return view('admin.archives.school-lists', [
            'applications' => $this->paginate($applications, $request, 10),
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
            'schoolClasses' => SchoolClass::query()->orderBy('sort_order')->get(),
            'learnerOptions' => Learner::query()->orderBy('surname')->orderBy('first_names')->get(),
            'search' => $search,
        ]);
    }

    public function showSchoolList(Request $request, Application $application): View
    {
        abort_unless($application->isArchived(), 404);

        $this->authorize('viewAny', LearnerEnrolmentItem::class);

        $application->load([
            'learner',
            'academicYear',
            'schoolClass',
            'learnerEnrolmentItems.enrolmentItem',
            'learnerEnrolmentItems.recordedBy',
        ]);

        $tableSort = TableSort::fromRequest($request, ['item', 'type', 'amount', 'status'], 'item');
        $items = $this->sortSchoolListItems($application->learnerEnrolmentItems, $tableSort['sort'], $tableSort['direction'], $request);

        return view('admin.school-lists.show', [
            'application' => $application,
            'items' => $items,
            'doneCount' => $items->filter(fn (LearnerEnrolmentItem $item): bool => $item->status?->isComplete() ?? false)->count(),
            'totalCount' => $items->count(),
            'sort' => $request->filled('sort') ? $tableSort['sort'] : '',
            'direction' => $tableSort['direction'],
        ]);
    }

    /**
     * @param  Collection<int, LearnerEnrolmentItem>  $items
     * @return Collection<int, LearnerEnrolmentItem>
     */
    protected function sortSchoolListItems(Collection $items, string $sort, string $direction, Request $request): Collection
    {
        if ($sort === 'item' && $direction === 'asc' && ! $request->filled('sort')) {
            return $items
                ->sortBy(fn (LearnerEnrolmentItem $item): int => $item->enrolmentItem?->sort_order ?? 0)
                ->values();
        }

        return TableCollectionSort::by($items, $direction, function (LearnerEnrolmentItem $item) use ($sort): string {
            return match ($sort) {
                'type' => (string) ($item->enrolmentItem?->kind?->getLabel() ?? ''),
                'amount' => (string) ($item->amount ?? ''),
                'status' => (string) ($item->status?->getLabel() ?? ''),
                default => (string) ($item->enrolmentItem?->name ?? ''),
            };
        });
    }

    /**
     * @param  Collection<int, Application>  $applications
     * @return LengthAwarePaginator<int, Application>
     */
    protected function paginate(Collection $applications, Request $request, int $perPage): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();

        return (new LengthAwarePaginator(
            $applications->forPage($page, $perPage)->values(),
            $applications->count(),
            $perPage,
            $page,
            ['path' => $request->url()],
        ))->withQueryString();
    }
}
