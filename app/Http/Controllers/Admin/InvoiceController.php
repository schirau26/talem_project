<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\SchoolClass;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Invoice::class);

        $invoices = Invoice::query()
            ->with(['learner', 'academicYear', 'application.schoolClass', 'allocations.payment'])
            ->when($request->filled('learner_id'), fn ($query) => $query->where('learner_id', $request->integer('learner_id')))
            ->when($request->filled('academic_year_id'), fn ($query) => $query->where('academic_year_id', $request->integer('academic_year_id')))
            ->when($request->filled('school_class_id'), function ($query) use ($request): void {
                $query->whereHas('application', fn ($query) => $query->where('school_class_id', $request->integer('school_class_id')));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->orderBy('due_on')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.invoices.index', [
            'invoices' => $invoices,
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
            'schoolClasses' => SchoolClass::query()->orderBy('sort_order')->get(),
            'learners' => Learner::query()->orderBy('surname')->orderBy('first_names')->get(),
            'statuses' => InvoiceStatus::cases(),
        ]);
    }

    public function show(Invoice $invoice): View
    {
        $this->authorize('view', $invoice);

        $invoice->load(['learner', 'academicYear', 'application.schoolClass', 'allocations.payment']);

        return view('admin.invoices.show', [
            'invoice' => $invoice,
        ]);
    }
}
