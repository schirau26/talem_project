<?php

namespace App\Http\Controllers\Admission;

use App\Actions\DeleteApplication;
use App\Actions\SaveApplication;
use App\Enums\Gender;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreApplicationRequest;
use App\Http\Requests\UpdateApplicationRequest;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\FinancialAgreement;
use App\Models\Guardian;
use App\Models\Learner;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Application::class);

        $requestedSort = $request->string('sort')->toString();
        $sort = $this->applicationSortColumn($requestedSort);
        $direction = in_array($requestedSort, $this->applicationSortableColumns(), true)
            ? $this->applicationSortDirection($request)
            : 'desc';

        $applications = Application::query()
            ->active()
            ->with(['learner', 'academicYear', 'schoolClass', 'financialAgreement'])
            ->tap(fn (Builder $query) => $this->applyApplicationFilters($query, $request))
            ->tap(fn (Builder $query) => $this->applyApplicationSort($query, $sort, $direction))
            ->paginate(10)
            ->withQueryString();

        return view('admin.applications.index', [
            'applications' => $applications,
            'learnerOptions' => Learner::query()->orderBy('surname')->orderBy('first_names')->get(),
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
            'schoolClasses' => SchoolClass::query()->orderBy('sort_order')->orderBy('name')->get(),
            'paymentMethods' => PaymentMethod::cases(),
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Application::class);

        return view('admin.applications.create', $this->formOptions());
    }

    public function store(StoreApplicationRequest $request, SaveApplication $saveApplication): RedirectResponse
    {
        $application = $saveApplication->handle($request->validated());

        return redirect()
            ->route('admin.applications.show', $application)
            ->with('status', 'Application created.');
    }

    public function show(Application $application): View
    {
        abort_if($application->isArchived(), 404);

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

    public function edit(Application $application): View
    {
        abort_if($application->isArchived(), 404);

        $this->authorize('update', $application);

        $application->load(['learner.guardians', 'financialAgreement']);

        return view('admin.applications.edit', [
            ...$this->formOptions(),
            'application' => $application,
            'form' => $this->formData($application),
        ]);
    }

    public function update(UpdateApplicationRequest $request, Application $application, SaveApplication $saveApplication): RedirectResponse
    {
        abort_if($application->isArchived(), 404);

        $saveApplication->handle($request->validated(), $application);

        return redirect()
            ->route('admin.applications.show', $application)
            ->with('status', 'Application updated.');
    }

    public function destroy(Application $application, DeleteApplication $deleteApplication): RedirectResponse
    {
        abort_if($application->isArchived(), 404);

        $this->authorize('delete', $application);

        try {
            $deleteApplication->handle($application);
        } catch (ValidationException $exception) {
            return redirect()
                ->route('admin.applications.show', $application)
                ->withErrors($exception->errors());
        }

        return redirect()
            ->route('admin.applications.index')
            ->with('status', 'Application deleted.');
    }

    public function downloadApplicationForm(Application $application): StreamedResponse
    {
        return $this->downloadDocument(
            $application,
            $application->application_form_path,
            $application->application_number.'-application-form.pdf',
        );
    }

    public function downloadFinancialAgreement(Application $application): StreamedResponse
    {
        return $this->downloadDocument(
            $application,
            $application->financial_agreement_path,
            $application->application_number.'-financial-agreement.pdf',
        );
    }

    public function downloadParentIdDocument(Application $application): StreamedResponse
    {
        return $this->downloadDocument(
            $application,
            $application->parent_id_document_path,
            $application->application_number.'-parent-id',
        );
    }

    public function downloadBirthCertificate(Application $application): StreamedResponse
    {
        return $this->downloadDocument(
            $application,
            $application->birth_certificate_path,
            $application->application_number.'-birth-certificate',
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(): array
    {
        return [
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
            'schoolClasses' => SchoolClass::query()->orderBy('sort_order')->get(),
            'genders' => Gender::cases(),
            'paymentMethods' => PaymentMethod::cases(),
            'currentAcademicYearId' => AcademicYear::query()->where('is_current', true)->value('id'),
            'learners' => Learner::query()
                ->with('guardians')
                ->orderBy('surname')
                ->orderBy('first_names')
                ->get(),
            'guardians' => Guardian::query()
                ->orderBy('surname')
                ->orderBy('first_names')
                ->get(),
        ];
    }

    /**
     * Nested form values for the edit screen, including decrypted guardian ID numbers.
     *
     * @return array<string, mixed>
     */
    protected function formData(Application $application): array
    {
        $learner = $application->learner;
        $primaryGuardian = $learner?->guardians->first(
            fn (Guardian $guardian): bool => (bool) $guardian->pivot?->is_primary,
        );
        $secondaryGuardian = $learner?->guardians->first(
            fn (Guardian $guardian): bool => ! (bool) $guardian->pivot?->is_primary,
        );

        return [
            'learner' => [
                'id' => $learner?->id,
                'first_names' => $learner?->first_names,
                'surname' => $learner?->surname,
                'date_of_birth' => $learner?->date_of_birth?->toDateString(),
                'gender' => $learner?->gender?->value,
                'nationality' => $learner?->nationality,
                'home_language' => $learner?->home_language,
            ],
            'primary_guardian' => $this->guardianFormData($primaryGuardian),
            'secondary_guardian' => $this->guardianFormData($secondaryGuardian),
            'health_condition' => $application->health_condition,
            'emergency_transport_allowed' => $application->emergency_transport_allowed,
            'academic_year_id' => $application->academic_year_id,
            'school_class_id' => $application->school_class_id,
            'starts_on' => $application->starts_on?->toDateString(),
            'is_reregistration' => $application->is_reregistration,
            'financial_agreement' => [
                'payment_method' => $application->financialAgreement?->payment_method?->value,
                'amount_per_month' => $application->financialAgreement?->amount_per_month,
                'payment_starts_on' => $application->financialAgreement?->payment_starts_on?->toDateString(),
            ],
            'declaration_accepted' => $application->declaration_accepted,
            'signed_on' => $application->signed_on?->toDateString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function guardianFormData(?Guardian $guardian): array
    {
        if ($guardian === null) {
            return [];
        }

        return [
            'id' => $guardian->id,
            'first_names' => $guardian->first_names,
            'surname' => $guardian->surname,
            'id_number' => $guardian->id_number,
            'cell_number' => $guardian->cell_number,
            'relationship' => $guardian->pivot?->relationship,
        ];
    }

    /**
     * Limit the applications table by the learner dropdown and each column filter.
     *
     * @param  Builder<Application>  $query
     */
    protected function applyApplicationFilters(Builder $query, Request $request): void
    {
        $query
            ->when($request->filled('learner_id'), fn (Builder $query) => $query->where('learner_id', $request->integer('learner_id')))
            ->when($request->filled('student_number'), function (Builder $query) use ($request): void {
                $query->whereHas('learner', fn (Builder $query) => $query->studentNumber($request->string('student_number')->toString()));
            })
            ->when($request->filled('application_number'), fn (Builder $query) => $query->where('application_number', 'like', '%'.$request->string('application_number')->toString().'%'))
            ->when($request->filled('academic_year_id'), fn (Builder $query) => $query->where('academic_year_id', $request->integer('academic_year_id')))
            ->when($request->filled('school_class_id'), fn (Builder $query) => $query->where('school_class_id', $request->integer('school_class_id')))
            ->when($request->filled('signed_on'), fn (Builder $query) => $query->whereDate('signed_on', $request->string('signed_on')->toString()));

        $paymentMethod = PaymentMethod::tryFrom($request->string('payment_method')->toString());

        if ($paymentMethod instanceof PaymentMethod) {
            $query->whereHas(
                'financialAgreement',
                fn (Builder $query) => $query->where('payment_method', $paymentMethod),
            );
        }
    }

    /**
     * Sort by a known column only, so a request cannot choose an unexpected field.
     *
     * @param  Builder<Application>  $query
     */
    protected function applyApplicationSort(Builder $query, string $sort, string $direction): void
    {
        if ($sort === 'learner') {
            $query->orderBy(
                Learner::query()->select('surname')->whereColumn('learners.id', 'applications.learner_id'),
                $direction,
            )->orderBy(
                Learner::query()->select('first_names')->whereColumn('learners.id', 'applications.learner_id'),
                $direction,
            );
        } elseif ($sort === 'school_class') {
            $query->orderBy(
                SchoolClass::query()->select('sort_order')->whereColumn('school_classes.id', 'applications.school_class_id'),
                $direction,
            )->orderBy(
                SchoolClass::query()->select('name')->whereColumn('school_classes.id', 'applications.school_class_id'),
                $direction,
            );
        } elseif ($sort === 'academic_year') {
            $query->orderBy(
                AcademicYear::query()->select('name')->whereColumn('academic_years.id', 'applications.academic_year_id'),
                $direction,
            );
        } elseif ($sort === 'payment_method') {
            $query->orderBy(
                FinancialAgreement::query()->select('payment_method')->whereColumn('financial_agreements.application_id', 'applications.id')->limit(1),
                $direction,
            );
        } else {
            $query->orderBy($sort, $direction);
        }

        $query->orderByDesc('id');
    }

    protected function applicationSortColumn(string $sort): string
    {
        return in_array($sort, $this->applicationSortableColumns(), true) ? $sort : 'created_at';
    }

    /**
     * @return list<string>
     */
    protected function applicationSortableColumns(): array
    {
        return ['application_number', 'learner', 'school_class', 'academic_year', 'payment_method', 'signed_on'];
    }

    protected function applicationSortDirection(Request $request): string
    {
        return $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';
    }

    protected function downloadDocument(Application $application, ?string $path, string $downloadName): StreamedResponse
    {
        $this->authorize('view', $application);

        abort_if(blank($path) || Storage::disk('local')->missing($path), 404);

        if (! str_contains(basename($downloadName), '.')) {
            $extension = pathinfo($path, PATHINFO_EXTENSION);
            $downloadName = filled($extension) ? $downloadName.'.'.$extension : $downloadName;
        }

        return Storage::disk('local')->download($path, $downloadName);
    }
}
