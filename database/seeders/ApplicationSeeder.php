<?php

namespace Database\Seeders;

use App\Actions\GenerateLearnerEnrolmentItems;
use App\Actions\GenerateLearnerInvoices;
use App\Enums\ApplicationStatus;
use App\Enums\Gender;
use App\Enums\PaymentMethod;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\FinancialAgreement;
use App\Models\Guardian;
use App\Models\Learner;
use App\Models\SchoolClass;
use Illuminate\Database\Seeder;

class ApplicationSeeder extends Seeder
{
    /**
     * Create 20 named 2026 applications, including three siblings who share one parent.
     */
    public function run(): void
    {
        $academicYear = AcademicYear::query()->where('is_current', true)->first()
            ?? AcademicYear::query()->first();
        $schoolClasses = SchoolClass::query()->get()->keyBy('name');

        if ($academicYear === null || $schoolClasses->isEmpty()) {
            return;
        }

        $sharedParent = Guardian::factory()->create([
            'first_names' => 'Maria',
            'surname' => 'Shilongo',
            'cell_number' => '0812345678',
        ]);

        foreach ($this->scenarios() as $scenario) {
            $schoolClass = $schoolClasses->get($scenario['class']);

            if ($schoolClass === null) {
                continue;
            }

            $learner = Learner::factory()->create([
                'first_names' => $scenario['first_names'],
                'surname' => $scenario['surname'],
                'date_of_birth' => $scenario['date_of_birth'],
                'gender' => $scenario['gender'],
            ]);

            if ($scenario['shared_parent']) {
                $learner->guardians()->attach($sharedParent->id, [
                    'relationship' => 'Mother',
                    'is_primary' => true,
                ]);
                $primaryGuardian = $sharedParent;
            } elseif ($scenario['one_guardian']) {
                $primaryGuardian = Guardian::factory()->create([
                    'surname' => $scenario['surname'],
                ]);
                $learner->guardians()->attach($primaryGuardian->id, [
                    'relationship' => 'Mother',
                    'is_primary' => true,
                ]);
            } else {
                $primaryGuardian = Guardian::factory()->create([
                    'surname' => $scenario['surname'],
                ]);
                $secondGuardian = Guardian::factory()->create([
                    'surname' => $scenario['surname'],
                ]);
                $learner->guardians()->attach($primaryGuardian->id, [
                    'relationship' => 'Mother',
                    'is_primary' => true,
                ]);
                $learner->guardians()->attach($secondGuardian->id, [
                    'relationship' => 'Father',
                    'is_primary' => false,
                ]);
            }

            $status = $scenario['status'];
            $paymentMethod = $scenario['payment_method'];
            $signedOn = $status === ApplicationStatus::Draft ? null : '2025-12-01';

            $application = Application::factory()
                ->for($learner)
                ->for($academicYear)
                ->for($schoolClass)
                ->create([
                    'application_number' => Application::nextNumber($academicYear),
                    'starts_on' => $scenario['starts_on'],
                    'status' => $status,
                    'declaration_accepted' => $status !== ApplicationStatus::Draft,
                    'signed_on' => $signedOn,
                    'signed_by_guardian_id' => $primaryGuardian?->id,
                    'health_condition' => 'Good',
                    'emergency_transport_allowed' => true,
                ]);

            FinancialAgreement::factory()
                ->for($application)
                ->create([
                    'payment_method' => $paymentMethod,
                    'amount_per_month' => $paymentMethod->defaultAmount(),
                    'payment_starts_on' => $scenario['payment_starts_on'],
                    'signed_by_guardian_id' => $primaryGuardian?->id,
                    'signed_on' => $signedOn,
                ]);

            $application->refresh();
            app(GenerateLearnerInvoices::class)->handle($application);
            app(GenerateLearnerEnrolmentItems::class)->handle($application, true);
        }
    }

    /**
     * Named admission cases covering every application status and both fee plans.
     *
     * @return list<array{
     *     first_names: string,
     *     surname: string,
     *     date_of_birth: string,
     *     gender: Gender,
     *     class: string,
     *     status: ApplicationStatus,
     *     payment_method: PaymentMethod,
     *     starts_on: string,
     *     payment_starts_on: string,
     *     shared_parent: bool,
     *     one_guardian: bool
     * }>
     */
    protected function scenarios(): array
    {
        return [
            [
                'first_names' => 'Anna',
                'surname' => 'Shilongo',
                'date_of_birth' => '2022-03-12',
                'gender' => Gender::Female,
                'class' => 'Nursery',
                'status' => ApplicationStatus::Enrolled,
                'payment_method' => PaymentMethod::Monthly,
                'starts_on' => '2026-01-13',
                'payment_starts_on' => '2026-01-05',
                'shared_parent' => true,
                'one_guardian' => true,
            ],
            [
                'first_names' => 'Ben',
                'surname' => 'Shilongo',
                'date_of_birth' => '2021-07-04',
                'gender' => Gender::Male,
                'class' => 'Early Childhood Development (ECD)',
                'status' => ApplicationStatus::Enrolled,
                'payment_method' => PaymentMethod::Monthly,
                'starts_on' => '2026-01-13',
                'payment_starts_on' => '2026-01-05',
                'shared_parent' => true,
                'one_guardian' => true,
            ],
            [
                'first_names' => 'Cara',
                'surname' => 'Shilongo',
                'date_of_birth' => '2020-11-19',
                'gender' => Gender::Female,
                'class' => 'Pre-Primary',
                'status' => ApplicationStatus::Enrolled,
                'payment_method' => PaymentMethod::FullTerm,
                'starts_on' => '2026-01-13',
                'payment_starts_on' => '2026-01-05',
                'shared_parent' => true,
                'one_guardian' => true,
            ],
            [
                'first_names' => 'David',
                'surname' => 'Amutenya',
                'date_of_birth' => '2022-01-08',
                'gender' => Gender::Male,
                'class' => 'Nursery',
                'status' => ApplicationStatus::Draft,
                'payment_method' => PaymentMethod::Monthly,
                'starts_on' => '2026-01-13',
                'payment_starts_on' => '2026-01-05',
                'shared_parent' => false,
                'one_guardian' => false,
            ],
            [
                'first_names' => 'Eva',
                'surname' => 'Nangolo',
                'date_of_birth' => '2021-05-22',
                'gender' => Gender::Female,
                'class' => 'Early Childhood Development (ECD)',
                'status' => ApplicationStatus::Submitted,
                'payment_method' => PaymentMethod::FullTerm,
                'starts_on' => '2026-01-13',
                'payment_starts_on' => '2026-01-05',
                'shared_parent' => false,
                'one_guardian' => false,
            ],
            [
                'first_names' => 'Frans',
                'surname' => 'Hamutenya',
                'date_of_birth' => '2020-09-02',
                'gender' => Gender::Male,
                'class' => 'Pre-Primary',
                'status' => ApplicationStatus::Accepted,
                'payment_method' => PaymentMethod::Monthly,
                'starts_on' => '2026-01-13',
                'payment_starts_on' => '2026-01-05',
                'shared_parent' => false,
                'one_guardian' => true,
            ],
            [
                'first_names' => 'Grace',
                'surname' => 'Iipinge',
                'date_of_birth' => '2022-06-15',
                'gender' => Gender::Female,
                'class' => 'Nursery',
                'status' => ApplicationStatus::Rejected,
                'payment_method' => PaymentMethod::FullTerm,
                'starts_on' => '2026-01-13',
                'payment_starts_on' => '2026-01-05',
                'shared_parent' => false,
                'one_guardian' => false,
            ],
            [
                'first_names' => 'Helvi',
                'surname' => 'Amupolo',
                'date_of_birth' => '2021-02-28',
                'gender' => Gender::Female,
                'class' => 'Early Childhood Development (ECD)',
                'status' => ApplicationStatus::Enrolled,
                'payment_method' => PaymentMethod::Monthly,
                'starts_on' => '2026-01-13',
                'payment_starts_on' => '2026-01-05',
                'shared_parent' => false,
                'one_guardian' => false,
            ],
            [
                'first_names' => 'Immanuel',
                'surname' => 'Shikongo',
                'date_of_birth' => '2020-04-11',
                'gender' => Gender::Male,
                'class' => 'Pre-Primary',
                'status' => ApplicationStatus::Enrolled,
                'payment_method' => PaymentMethod::Monthly,
                'starts_on' => '2026-01-13',
                'payment_starts_on' => '2026-01-05',
                'shared_parent' => false,
                'one_guardian' => false,
            ],
            [
                'first_names' => 'Johanna',
                'surname' => 'Nekongo',
                'date_of_birth' => '2022-08-30',
                'gender' => Gender::Female,
                'class' => 'Nursery',
                'status' => ApplicationStatus::Enrolled,
                'payment_method' => PaymentMethod::Monthly,
                'starts_on' => '2026-01-13',
                'payment_starts_on' => '2026-01-05',
                'shared_parent' => false,
                'one_guardian' => true,
            ],
            [
                'first_names' => 'Kaino',
                'surname' => 'Uushona',
                'date_of_birth' => '2021-10-07',
                'gender' => Gender::Female,
                'class' => 'Early Childhood Development (ECD)',
                'status' => ApplicationStatus::Enrolled,
                'payment_method' => PaymentMethod::Monthly,
                'starts_on' => '2026-01-13',
                'payment_starts_on' => '2026-01-05',
                'shared_parent' => false,
                'one_guardian' => false,
            ],
            [
                'first_names' => 'Lukas',
                'surname' => 'Nghipandulwa',
                'date_of_birth' => '2020-12-01',
                'gender' => Gender::Male,
                'class' => 'Pre-Primary',
                'status' => ApplicationStatus::Enrolled,
                'payment_method' => PaymentMethod::FullTerm,
                'starts_on' => '2026-01-13',
                'payment_starts_on' => '2026-01-05',
                'shared_parent' => false,
                'one_guardian' => false,
            ],
            [
                'first_names' => 'Martha',
                'surname' => 'Shaanika',
                'date_of_birth' => '2022-04-18',
                'gender' => Gender::Female,
                'class' => 'Nursery',
                'status' => ApplicationStatus::Enrolled,
                'payment_method' => PaymentMethod::FullTerm,
                'starts_on' => '2026-01-13',
                'payment_starts_on' => '2026-01-05',
                'shared_parent' => false,
                'one_guardian' => false,
            ],
            [
                'first_names' => 'Naftal',
                'surname' => 'Kambonde',
                'date_of_birth' => '2021-01-25',
                'gender' => Gender::Male,
                'class' => 'Early Childhood Development (ECD)',
                'status' => ApplicationStatus::Enrolled,
                'payment_method' => PaymentMethod::Monthly,
                'starts_on' => '2026-01-13',
                'payment_starts_on' => '2026-01-05',
                'shared_parent' => false,
                'one_guardian' => true,
            ],
            [
                'first_names' => 'Olivia',
                'surname' => 'Tjombe',
                'date_of_birth' => '2020-07-09',
                'gender' => Gender::Female,
                'class' => 'Pre-Primary',
                'status' => ApplicationStatus::Enrolled,
                'payment_method' => PaymentMethod::Monthly,
                'starts_on' => '2026-06-01',
                'payment_starts_on' => '2026-06-01',
                'shared_parent' => false,
                'one_guardian' => false,
            ],
            [
                'first_names' => 'Petrus',
                'surname' => 'Iiyambo',
                'date_of_birth' => '2022-09-14',
                'gender' => Gender::Male,
                'class' => 'Nursery',
                'status' => ApplicationStatus::Enrolled,
                'payment_method' => PaymentMethod::Monthly,
                'starts_on' => '2026-01-13',
                'payment_starts_on' => '2026-01-05',
                'shared_parent' => false,
                'one_guardian' => false,
            ],
            [
                'first_names' => 'Rachel',
                'surname' => 'Mwanyangapo',
                'date_of_birth' => '2021-03-03',
                'gender' => Gender::Female,
                'class' => 'Early Childhood Development (ECD)',
                'status' => ApplicationStatus::Draft,
                'payment_method' => PaymentMethod::Monthly,
                'starts_on' => '2026-01-13',
                'payment_starts_on' => '2026-01-05',
                'shared_parent' => false,
                'one_guardian' => false,
            ],
            [
                'first_names' => 'Simon',
                'surname' => 'Haikali',
                'date_of_birth' => '2020-02-16',
                'gender' => Gender::Male,
                'class' => 'Pre-Primary',
                'status' => ApplicationStatus::Submitted,
                'payment_method' => PaymentMethod::FullTerm,
                'starts_on' => '2026-01-13',
                'payment_starts_on' => '2026-01-05',
                'shared_parent' => false,
                'one_guardian' => true,
            ],
            [
                'first_names' => 'Tuli',
                'surname' => 'Nambala',
                'date_of_birth' => '2021-12-21',
                'gender' => Gender::Female,
                'class' => 'Early Childhood Development (ECD)',
                'status' => ApplicationStatus::Enrolled,
                'payment_method' => PaymentMethod::Monthly,
                'starts_on' => '2026-01-13',
                'payment_starts_on' => '2026-01-05',
                'shared_parent' => false,
                'one_guardian' => false,
            ],
            [
                'first_names' => 'Usko',
                'surname' => 'Ashipala',
                'date_of_birth' => '2022-05-05',
                'gender' => Gender::Male,
                'class' => 'Nursery',
                'status' => ApplicationStatus::Accepted,
                'payment_method' => PaymentMethod::Monthly,
                'starts_on' => '2026-01-13',
                'payment_starts_on' => '2026-01-05',
                'shared_parent' => false,
                'one_guardian' => false,
            ],
        ];
    }
}
