<?php

namespace App\Http\Controllers\Admin;

use App\Actions\DeleteApplication;
use App\Actions\SaveApplication;
use App\Enums\ApplicationStatus;
use App\Enums\Gender;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreApplicationRequest;
use App\Http\Requests\UpdateApplicationRequest;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\FeeSchedule;
use App\Models\Guardian;
use App\Models\Learner;
use App\Models\SchoolClass;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Application::class);

        $applications = Application::query()
            ->with(['learner', 'academicYear', 'schoolClass', 'financialAgreement'])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->toString();

                $query->where(function ($query) use ($search): void {
                    $query->where('application_number', 'like', '%'.$search.'%')
                        ->orWhereHas('learner', function ($query) use ($search): void {
                            $query->where('first_names', 'like', '%'.$search.'%')
                                ->orWhere('surname', 'like', '%'.$search.'%');
                        });
                });
            })
            ->when($request->filled('academic_year_id'), fn ($query) => $query->where('academic_year_id', $request->integer('academic_year_id')))
            ->when($request->filled('school_class_id'), fn ($query) => $query->where('school_class_id', $request->integer('school_class_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->latest()
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.applications.index', [
            'applications' => $applications,
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
            'schoolClasses' => SchoolClass::query()->orderBy('sort_order')->get(),
            'statuses' => ApplicationStatus::cases(),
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
        $this->authorize('view', $application);

        $application->load([
            'learner.guardians',
            'academicYear',
            'schoolClass',
            'financialAgreement',
            'signedByGuardian',
            'invoices.allocations.payment',
            'learner.payments',
        ]);

        return view('admin.applications.show', [
            'application' => $application,
        ]);
    }

    public function edit(Application $application): View
    {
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
        $saveApplication->handle($request->validated(), $application);

        return redirect()
            ->route('admin.applications.show', $application)
            ->with('status', 'Application updated.');
    }

    public function destroy(Application $application, DeleteApplication $deleteApplication): RedirectResponse
    {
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

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(): array
    {
        return [
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
            'schoolClasses' => SchoolClass::query()->orderBy('sort_order')->get(),
            'genders' => Gender::cases(),
            'statuses' => ApplicationStatus::cases(),
            'paymentMethods' => PaymentMethod::cases(),
            'feeScheduleAmounts' => FeeSchedule::query()
                ->where('is_active', true)
                ->get()
                ->mapWithKeys(fn (FeeSchedule $feeSchedule): array => [
                    $feeSchedule->academic_year_id.':'.($feeSchedule->school_class_id ?? '').':'.$feeSchedule->payment_method->value => $feeSchedule->amount,
                ]),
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
            'status' => $application->status?->value,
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
}
