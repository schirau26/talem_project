<?php

namespace App\Actions;

use App\Enums\PaymentMethod;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Guardian;
use App\Models\Learner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class SaveApplication
{
    public function __construct(
        private GenerateLearnerInvoices $generateLearnerInvoices,
        private GenerateLearnerEnrolmentItems $generateLearnerEnrolmentItems,
        private ArchiveLearnerHistory $archiveLearnerHistory,
        private AssignLearnerStudentNumber $assignLearnerStudentNumber,
    ) {}

    /**
     * Create or update an application together with its learner, guardians, and financial agreement.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, ?Application $application = null): Application
    {
        return DB::transaction(function () use ($data, $application): Application {
            $learner = $this->saveLearner($data['learner'] ?? [], $application);
            $primaryGuardian = $this->saveGuardian($data['primary_guardian'] ?? []);
            $secondaryGuardian = $this->saveOptionalGuardian($data['secondary_guardian'] ?? []);

            $this->syncGuardians($learner, $primaryGuardian, $data['primary_guardian']['relationship'] ?? null, $secondaryGuardian, $data['secondary_guardian']['relationship'] ?? null);

            $academicYear = AcademicYear::query()->findOrFail($data['academic_year_id']);

            $this->ensureLearnerIsUniqueForYear($learner, $academicYear, $application);

            $isNewApplication = $application === null;

            $applicationData = [
                'learner_id' => $learner->id,
                'academic_year_id' => $academicYear->id,
                'school_class_id' => $data['school_class_id'],
                'starts_on' => $data['starts_on'] ?? null,
                'is_reregistration' => (bool) ($data['is_reregistration'] ?? false),
                'health_condition' => $data['health_condition'] ?? null,
                'emergency_transport_allowed' => $data['emergency_transport_allowed'] ?? null,
                'declaration_accepted' => (bool) ($data['declaration_accepted'] ?? false),
                'signed_on' => $data['signed_on'] ?? null,
                'signed_by_guardian_id' => $primaryGuardian->id,
            ];

            if ($isNewApplication) {
                $applicationData['application_number'] = Application::pendingNumber();
                $application = Application::query()->create($applicationData);
                $application->assignNumberFromId();
            } else {
                $application->update($applicationData);
            }

            $this->saveFinancialAgreement($application, $data['financial_agreement'] ?? [], $primaryGuardian);
            $this->saveDocuments($application, $data);

            $application->refresh();
            $this->generateLearnerInvoices->handle($application);
            $this->generateLearnerEnrolmentItems->handle($application, $isNewApplication);

            if ($isNewApplication && $application->is_reregistration) {
                $this->archiveLearnerHistory->handle($application);
            }

            $this->assignLearnerStudentNumber->handle($learner->fresh() ?? $learner);

            return $application->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function saveLearner(array $data, ?Application $application = null): Learner
    {
        $attributes = Arr::only($data, [
            'first_names',
            'surname',
            'date_of_birth',
            'gender',
            'nationality',
            'home_language',
        ]);

        if ($application?->learner !== null) {
            $application->learner->update($attributes);

            return $application->learner;
        }

        $learnerId = $data['id'] ?? null;

        if (filled($learnerId)) {
            $learner = Learner::query()->findOrFail($learnerId);
            $learner->update($attributes);

            return $learner;
        }

        return Learner::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function saveGuardian(array $data): Guardian
    {
        $attributes = Arr::only($data, [
            'first_names',
            'surname',
            'id_number',
            'cell_number',
        ]);

        $guardianId = $data['id'] ?? null;

        if (filled($guardianId)) {
            $guardian = Guardian::query()->findOrFail($guardianId);
            $guardian->update($attributes);

            return $guardian;
        }

        return Guardian::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function saveOptionalGuardian(array $data): ?Guardian
    {
        if (blank($data['first_names'] ?? null) && blank($data['surname'] ?? null) && blank($data['id'] ?? null)) {
            return null;
        }

        return $this->saveGuardian($data);
    }

    protected function syncGuardians(
        Learner $learner,
        Guardian $primaryGuardian,
        ?string $primaryRelationship,
        ?Guardian $secondaryGuardian,
        ?string $secondaryRelationship,
    ): void {
        $sync = [
            $primaryGuardian->id => [
                'relationship' => $primaryRelationship,
                'is_primary' => true,
            ],
        ];

        if ($secondaryGuardian !== null && $secondaryGuardian->isNot($primaryGuardian)) {
            $sync[$secondaryGuardian->id] = [
                'relationship' => $secondaryRelationship,
                'is_primary' => false,
            ];
        }

        $learner->guardians()->sync($sync);
    }

    protected function ensureLearnerIsUniqueForYear(Learner $learner, AcademicYear $academicYear, ?Application $application): void
    {
        $duplicateExists = Application::query()
            ->whereBelongsTo($learner)
            ->whereBelongsTo($academicYear)
            ->when($application !== null, fn ($query) => $query->whereKeyNot($application->id))
            ->exists();

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                'academic_year_id' => 'This learner already has an application for the selected year.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function saveFinancialAgreement(Application $application, array $data, Guardian $primaryGuardian): void
    {
        $paymentMethod = $data['payment_method'] ?? PaymentMethod::Monthly;
        $paymentMethod = $paymentMethod instanceof PaymentMethod
            ? $paymentMethod
            : PaymentMethod::from((string) $paymentMethod);

        $application->financialAgreement()->updateOrCreate(
            ['application_id' => $application->id],
            [
                'payment_method' => $paymentMethod,
                'amount_per_month' => $data['amount_per_month'] ?? $paymentMethod->defaultAmount(),
                'payment_starts_on' => $data['payment_starts_on'] ?? null,
                'signed_by_guardian_id' => $primaryGuardian->id,
                'signed_on' => $data['signed_on'] ?? $application->signed_on,
            ],
        );
    }

    /**
     * Store newly uploaded PDFs and keep the existing files when no replacement is sent.
     *
     * @param  array<string, mixed>  $data
     */
    protected function saveDocuments(Application $application, array $data): void
    {
        $updates = [];

        $applicationFormPath = $this->storeDocument(
            $application,
            $data['application_form'] ?? null,
            $application->application_form_path,
        );

        if ($applicationFormPath !== $application->application_form_path) {
            $updates['application_form_path'] = $applicationFormPath;
        }

        $financialAgreementPath = $this->storeDocument(
            $application,
            $data['financial_agreement_document'] ?? null,
            $application->financial_agreement_path,
        );

        if ($financialAgreementPath !== $application->financial_agreement_path) {
            $updates['financial_agreement_path'] = $financialAgreementPath;
        }

        if ($updates !== []) {
            $application->update($updates);
        }
    }

    protected function storeDocument(Application $application, mixed $file, ?string $existingPath): ?string
    {
        if (! $file instanceof UploadedFile) {
            return $existingPath;
        }

        $storedPath = $file->store('applications/'.$application->id, 'local');

        if ($storedPath === false) {
            throw new RuntimeException('The uploaded PDF could not be stored.');
        }

        if (filled($existingPath) && $existingPath !== $storedPath) {
            Storage::disk('local')->delete($existingPath);
        }

        return $storedPath;
    }
}
