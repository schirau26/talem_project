<?php

use App\Actions\SaveApplication;
use App\Enums\ApplicationStatus;
use App\Enums\Gender;
use App\Enums\PaymentMethod;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\FinancialAgreement;
use App\Models\Guardian;
use App\Models\Learner;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Validation\ValidationException;

it('redirects guests away from the applications table', function () {
    $this->get('/admin/applications')
        ->assertRedirect('/admin/login');
});

it('lists applications for a signed-in admin', function () {
    $admin = User::factory()->create();
    $application = Application::factory()->create([
        'application_number' => 'TALEM-2027-0001',
        'health_condition' => 'Confidential asthma notes',
    ]);

    $this->actingAs($admin)
        ->get('/admin/applications')
        ->assertOk()
        ->assertSee('TALEM-2027-0001')
        ->assertSee($application->learner->full_name)
        ->assertDontSee('Confidential asthma notes');
});

it('creates an application with learner, guardians, and financial agreement', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create(['name' => 'Pre-Primary']);

    $this->actingAs($admin)
        ->post('/admin/applications', [
            'learner' => [
                'first_names' => 'Anna',
                'surname' => 'Shilongo',
                'date_of_birth' => '2020-03-15',
                'gender' => Gender::Female->value,
                'nationality' => 'Namibian',
                'home_language' => 'Oshiwambo',
            ],
            'primary_guardian' => [
                'first_names' => 'Maria',
                'surname' => 'Shilongo',
                'id_number' => '90010100001',
                'cell_number' => '0811111111',
                'relationship' => 'Mother',
            ],
            'secondary_guardian' => [
                'first_names' => 'Petrus',
                'surname' => 'Shilongo',
                'id_number' => '88010100002',
                'cell_number' => '0812222222',
                'relationship' => 'Father',
            ],
            'academic_year_id' => $academicYear->id,
            'school_class_id' => $schoolClass->id,
            'starts_on' => '2027-01-13',
            'status' => ApplicationStatus::Submitted->value,
            'health_condition' => 'Good',
            'emergency_transport_allowed' => '1',
            'declaration_accepted' => '1',
            'signed_on' => '2026-12-01',
            'financial_agreement' => [
                'payment_method' => PaymentMethod::Monthly->value,
                'amount_per_month' => '500.00',
                'payment_starts_on' => '2027-01-05',
            ],
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('learners', [
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $this->assertDatabaseHas('guardians', [
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
        'cell_number' => '0811111111',
    ]);
    $this->assertDatabaseHas('applications', [
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
        'status' => ApplicationStatus::Submitted->value,
    ]);
    $this->assertDatabaseHas('financial_agreements', [
        'payment_method' => PaymentMethod::Monthly->value,
        'amount_per_month' => '500.00',
    ]);
});

it('rejects an application form with a missing learner surname', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create();

    $this->actingAs($admin)
        ->from('/admin/applications/create')
        ->post('/admin/applications', [
            'learner' => [
                'first_names' => 'Anna',
                'surname' => null,
                'date_of_birth' => '2020-03-15',
                'gender' => Gender::Female->value,
            ],
            'primary_guardian' => [
                'first_names' => 'Maria',
                'surname' => 'Shilongo',
            ],
            'academic_year_id' => $academicYear->id,
            'school_class_id' => $schoolClass->id,
            'status' => ApplicationStatus::Draft->value,
            'financial_agreement' => [
                'payment_method' => PaymentMethod::Monthly->value,
                'amount_per_month' => '500.00',
            ],
        ])
        ->assertRedirect('/admin/applications/create')
        ->assertSessionHasErrors(['learner.surname']);

    $this->assertDatabaseMissing('learners', [
        'first_names' => 'Anna',
    ]);
});

it('rejects a second application for the same learner and year', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create();
    $firstYear = AcademicYear::factory()->create(['name' => '2027']);
    $secondYear = AcademicYear::factory()->create(['name' => '2028']);
    $schoolClass = SchoolClass::factory()->create();

    Application::factory()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $firstYear->id,
        'school_class_id' => $schoolClass->id,
        'application_number' => 'TALEM-2027-0001',
    ]);
    $laterApplication = Application::factory()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $secondYear->id,
        'school_class_id' => $schoolClass->id,
        'application_number' => 'TALEM-2028-0001',
    ]);

    $this->actingAs($admin);

    expect(fn () => app(SaveApplication::class)->handle([
        'learner' => [
            'first_names' => $learner->first_names,
            'surname' => $learner->surname,
            'date_of_birth' => $learner->date_of_birth->toDateString(),
            'gender' => $learner->gender->value,
        ],
        'primary_guardian' => [
            'first_names' => 'Maria',
            'surname' => 'Shilongo',
        ],
        'academic_year_id' => $firstYear->id,
        'school_class_id' => $schoolClass->id,
        'status' => ApplicationStatus::Draft->value,
        'financial_agreement' => [
            'payment_method' => PaymentMethod::Monthly->value,
            'amount_per_month' => '500.00',
        ],
    ], $laterApplication))->toThrow(ValidationException::class);

    $this->assertDatabaseHas('applications', [
        'id' => $laterApplication->id,
        'academic_year_id' => $secondYear->id,
    ]);
});

it('updates an application from the edit form', function () {
    $admin = User::factory()->create();
    $application = Application::factory()->create([
        'status' => ApplicationStatus::Draft,
    ]);
    $guardian = Guardian::factory()->create();
    $application->learner->guardians()->attach($guardian->id, [
        'relationship' => 'Mother',
        'is_primary' => true,
    ]);
    FinancialAgreement::factory()->create([
        'application_id' => $application->id,
        'payment_method' => PaymentMethod::Monthly,
        'amount_per_month' => '500.00',
    ]);

    $this->actingAs($admin)
        ->put('/admin/applications/'.$application->id, [
            'learner' => [
                'first_names' => $application->learner->first_names,
                'surname' => $application->learner->surname,
                'date_of_birth' => $application->learner->date_of_birth->toDateString(),
                'gender' => $application->learner->gender->value,
            ],
            'primary_guardian' => [
                'id' => $guardian->id,
                'first_names' => $guardian->first_names,
                'surname' => $guardian->surname,
            ],
            'academic_year_id' => $application->academic_year_id,
            'school_class_id' => $application->school_class_id,
            'status' => ApplicationStatus::Accepted->value,
            'financial_agreement' => [
                'payment_method' => PaymentMethod::Monthly->value,
                'amount_per_month' => '500.00',
            ],
        ])
        ->assertRedirect(route('admin.applications.show', $application));

    $this->assertDatabaseHas('applications', [
        'id' => $application->id,
        'status' => ApplicationStatus::Accepted->value,
    ]);
});

it('reuses an existing learner when creating a re-registration', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
        'date_of_birth' => '2020-03-15',
        'gender' => Gender::Female,
    ]);
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2028']);
    $schoolClass = SchoolClass::factory()->create(['name' => 'Grade 1']);

    $this->actingAs($admin)
        ->post('/admin/applications', [
            'learner' => [
                'id' => $learner->id,
                'first_names' => 'Anna',
                'surname' => 'Shilongo',
                'date_of_birth' => '2020-03-15',
                'gender' => Gender::Female->value,
            ],
            'primary_guardian' => [
                'first_names' => 'Maria',
                'surname' => 'Shilongo',
            ],
            'academic_year_id' => $academicYear->id,
            'school_class_id' => $schoolClass->id,
            'is_reregistration' => '1',
            'status' => ApplicationStatus::Draft->value,
            'financial_agreement' => [
                'payment_method' => PaymentMethod::Monthly->value,
                'amount_per_month' => '500.00',
            ],
        ])
        ->assertRedirect();

    expect(Learner::query()->where('surname', 'Shilongo')->count())->toBe(1);

    $this->assertDatabaseHas('applications', [
        'learner_id' => $learner->id,
        'academic_year_id' => $academicYear->id,
        'is_reregistration' => true,
    ]);
});

it('rejects a re-registration that does not choose an existing child', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create();

    $this->actingAs($admin)
        ->from('/admin/applications/create')
        ->post('/admin/applications', [
            'learner' => [
                'first_names' => 'Anna',
                'surname' => 'Shilongo',
                'date_of_birth' => '2020-03-15',
                'gender' => Gender::Female->value,
            ],
            'primary_guardian' => [
                'first_names' => 'Maria',
                'surname' => 'Shilongo',
            ],
            'academic_year_id' => $academicYear->id,
            'school_class_id' => $schoolClass->id,
            'is_reregistration' => '1',
            'status' => ApplicationStatus::Draft->value,
            'financial_agreement' => [
                'payment_method' => PaymentMethod::Monthly->value,
                'amount_per_month' => '500.00',
            ],
        ])
        ->assertRedirect('/admin/applications/create')
        ->assertSessionHasErrors(['learner.id' => 'Choose the existing child for this re-registration.']);

    $this->assertDatabaseMissing('learners', [
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
});

it('links an existing guardian to a different child', function () {
    $admin = User::factory()->create();
    $guardian = Guardian::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
        'cell_number' => '0811111111',
    ]);
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/applications', [
            'learner' => [
                'first_names' => 'Petrus',
                'surname' => 'Shilongo',
                'date_of_birth' => '2021-04-10',
                'gender' => Gender::Male->value,
            ],
            'primary_guardian' => [
                'id' => $guardian->id,
                'first_names' => 'Maria',
                'surname' => 'Shilongo',
                'cell_number' => '0811111111',
                'relationship' => 'Mother',
            ],
            'academic_year_id' => $academicYear->id,
            'school_class_id' => $schoolClass->id,
            'status' => ApplicationStatus::Draft->value,
            'financial_agreement' => [
                'payment_method' => PaymentMethod::Monthly->value,
                'amount_per_month' => '500.00',
            ],
        ])
        ->assertRedirect();

    expect(Guardian::query()->where('surname', 'Shilongo')->count())->toBe(1);

    $learner = Learner::query()->where('first_names', 'Petrus')->first();

    expect($learner)->not->toBeNull()
        ->and($learner->guardians()->whereKey($guardian->id)->exists())->toBeTrue();
});

it('deletes the child and unshared parent when the last application is deleted', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create();
    $guardian = Guardian::factory()->create();
    $learner->guardians()->attach($guardian->id, [
        'relationship' => 'Mother',
        'is_primary' => true,
    ]);
    $application = Application::factory()->create([
        'learner_id' => $learner->id,
    ]);

    $this->actingAs($admin)
        ->delete('/admin/applications/'.$application->id)
        ->assertRedirect('/admin/applications');

    $this->assertModelMissing($application);
    $this->assertModelMissing($learner);
    $this->assertModelMissing($guardian);
});

it('keeps a parent who is linked to another child when an application is deleted', function () {
    $admin = User::factory()->create();
    $guardian = Guardian::factory()->create();
    $firstLearner = Learner::factory()->create();
    $secondLearner = Learner::factory()->create();
    $firstLearner->guardians()->attach($guardian->id, [
        'relationship' => 'Mother',
        'is_primary' => true,
    ]);
    $secondLearner->guardians()->attach($guardian->id, [
        'relationship' => 'Mother',
        'is_primary' => true,
    ]);
    $application = Application::factory()->create([
        'learner_id' => $firstLearner->id,
    ]);
    Application::factory()->create([
        'learner_id' => $secondLearner->id,
    ]);

    $this->actingAs($admin)
        ->delete('/admin/applications/'.$application->id)
        ->assertRedirect('/admin/applications');

    $this->assertModelMissing($firstLearner);
    $this->assertModelExists($secondLearner);
    $this->assertModelExists($guardian);
});

it('keeps the child when one of two yearly applications is deleted', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create();
    $guardian = Guardian::factory()->create();
    $learner->guardians()->attach($guardian->id, [
        'relationship' => 'Mother',
        'is_primary' => true,
    ]);
    $firstYear = AcademicYear::factory()->create(['name' => '2027']);
    $secondYear = AcademicYear::factory()->create(['name' => '2028']);
    $schoolClass = SchoolClass::factory()->create();
    $firstApplication = Application::factory()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $firstYear->id,
        'school_class_id' => $schoolClass->id,
        'application_number' => 'TALEM-2027-0001',
    ]);
    $secondApplication = Application::factory()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $secondYear->id,
        'school_class_id' => $schoolClass->id,
        'application_number' => 'TALEM-2028-0001',
    ]);

    $this->actingAs($admin)
        ->delete('/admin/applications/'.$firstApplication->id)
        ->assertRedirect('/admin/applications');

    $this->assertModelMissing($firstApplication);
    $this->assertModelExists($secondApplication);
    $this->assertModelExists($learner);
    $this->assertModelExists($guardian);
});

it('shows the calculated age on the application view page', function () {
    $this->travelTo('2027-06-01');

    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'date_of_birth' => '2020-06-01',
    ]);
    $application = Application::factory()->create([
        'learner_id' => $learner->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/applications/'.$application->id)
        ->assertOk()
        ->assertSeeInOrder(['Age', '7']);
});
