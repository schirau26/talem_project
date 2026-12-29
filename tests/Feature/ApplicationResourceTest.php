<?php

use App\Actions\SaveApplication;
use App\Enums\Gender;
use App\Enums\PaymentMethod;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\FinancialAgreement;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
        ->assertSee('Filters')
        ->assertSee('All learners')
        ->assertSee('Search')
        ->assertSee('Filter by learner')
        ->assertSee('Filter by application number')
        ->assertSee('Filter by class')
        ->assertSee('Filter by year')
        ->assertDontSee('Filter by status')
        ->assertDontSee('>Status</span>', false)
        ->assertSee('Filter by payment method')
        ->assertSee('Filter by signed on')
        ->assertSee('data-row-href="'.route('admin.applications.show', $application).'"', false)
        ->assertSee('Open '.$application->application_number)
        ->assertDontSee('Search number or learner')
        ->assertDontSee('Confidential asthma notes');
});

it('saves an application without a status field and creates invoices', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $schoolClass = SchoolClass::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/applications', applicationFormPayload($academicYear, $schoolClass))
        ->assertRedirect();

    $application = Application::query()->first();

    expect($application)->not->toBeNull();
    expect(Invoice::query()->where('application_id', $application->id)->count())->toBeGreaterThan(0);
});

it('keeps the application edit link on a clickable table row', function () {
    $admin = User::factory()->create();
    $application = Application::factory()->create([
        'application_number' => 'TALEM-2027-0001',
    ]);

    $this->actingAs($admin)
        ->get('/admin/applications')
        ->assertOk()
        ->assertSee(route('admin.applications.edit', $application), false);
});

it('filters the applications table by the selected learner', function () {
    $admin = User::factory()->create();
    $anna = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $ben = Learner::factory()->create([
        'first_names' => 'Ben',
        'surname' => 'Amutenya',
    ]);
    Application::factory()->create([
        'application_number' => 'TALEM-2027-0001',
        'learner_id' => $anna->id,
    ]);
    Application::factory()->create([
        'application_number' => 'TALEM-2027-0002',
        'learner_id' => $ben->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/applications?learner_id='.$anna->id)
        ->assertOk()
        ->assertSee('TALEM-2027-0001')
        ->assertSee('Ben Amutenya')
        ->assertDontSee('TALEM-2027-0002');
});

it('filters the applications table by a column', function (string $query) {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2026']);
    $otherYear = AcademicYear::factory()->create(['name' => '2025']);
    $nursery = SchoolClass::factory()->nursery()->create();
    $prePrimary = SchoolClass::factory()->create([
        'name' => 'Pre-Primary',
        'sort_order' => 3,
    ]);
    $matching = Application::factory()->create([
        'application_number' => 'TALEM-2026-0001',
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $nursery->id,
        'signed_on' => '2026-01-10',
    ]);
    $other = Application::factory()->create([
        'application_number' => 'TALEM-2025-0002',
        'academic_year_id' => $otherYear->id,
        'school_class_id' => $prePrimary->id,
        'signed_on' => '2025-01-10',
    ]);
    FinancialAgreement::factory()->create([
        'application_id' => $matching->id,
        'payment_method' => PaymentMethod::Monthly,
    ]);
    FinancialAgreement::factory()->create([
        'application_id' => $other->id,
        'payment_method' => PaymentMethod::FullTerm,
    ]);

    $replacements = [
        '{year}' => (string) $academicYear->id,
        '{class}' => (string) $nursery->id,
    ];

    $this->actingAs($admin)
        ->get('/admin/applications?'.strtr($query, $replacements))
        ->assertOk()
        ->assertSee('TALEM-2026-0001')
        ->assertDontSee('TALEM-2025-0002');
})->with([
    'application number' => 'application_number=2026-0001',
    'class' => 'school_class_id={class}',
    'year' => 'academic_year_id={year}',
    'payment method' => 'payment_method=monthly',
    'signed on' => 'signed_on=2026-01-10',
]);

it('sorts the applications table by application number', function (string $direction, array $order) {
    $admin = User::factory()->create();
    Application::factory()->create([
        'application_number' => 'TALEM-2027-0002',
    ]);
    Application::factory()->create([
        'application_number' => 'TALEM-2027-0001',
    ]);

    $this->actingAs($admin)
        ->get('/admin/applications?sort=application_number&direction='.$direction)
        ->assertOk()
        ->assertSeeInOrder($order);
})->with([
    'ascending' => ['asc', ['TALEM-2027-0001', 'TALEM-2027-0002']],
    'descending' => ['desc', ['TALEM-2027-0002', 'TALEM-2027-0001']],
]);

it('ignores an unknown applications table sort column', function () {
    $admin = User::factory()->create();
    Application::factory()->create([
        'application_number' => 'TALEM-2027-0001',
    ]);

    $this->actingAs($admin)
        ->get('/admin/applications?sort=health_condition&direction=asc')
        ->assertOk()
        ->assertSee('TALEM-2027-0001')
        ->assertDontSee('Sorted ascending');
});

it('escapes an application column filter value', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/applications?application_number='.urlencode('<script>alert(1)</script>'))
        ->assertOk()
        ->assertSee('value="&lt;script&gt;alert(1)&lt;/script&gt;"', false)
        ->assertDontSee('value="<script>alert(1)</script>"', false);
});

it('escapes an application number on the applications table', function () {
    $admin = User::factory()->create();
    Application::factory()->create([
        'application_number' => '<script>alert(1)</script>',
    ]);

    $this->actingAs($admin)
        ->get('/admin/applications')
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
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
    ]);
    $this->assertDatabaseHas('financial_agreements', [
        'payment_method' => PaymentMethod::Monthly->value,
        'amount_per_month' => '500.00',
    ]);
});

it('assigns an application number from the new application id', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/applications', applicationFormPayload($academicYear, $schoolClass))
        ->assertRedirect();

    $application = Application::query()->first();

    expect($application)->not->toBeNull()
        ->and($application->id)->toBe(1)
        ->and($application->application_number)->toBe('TALEM-2027-0001');

    $this->assertDatabaseHas('applications', [
        'id' => 1,
        'application_number' => 'TALEM-2027-0001',
    ]);
});

it('does not reuse an application number after an earlier application is deleted', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/applications', applicationFormPayload($academicYear, $schoolClass))
        ->assertRedirect();

    $this->actingAs($admin)
        ->post('/admin/applications', [
            ...applicationFormPayload($academicYear, $schoolClass),
            'learner' => [
                'first_names' => 'Ben',
                'surname' => 'Amutenya',
                'date_of_birth' => '2020-04-16',
                'gender' => Gender::Male->value,
            ],
        ])
        ->assertRedirect();

    $firstApplication = Application::query()->where('application_number', 'TALEM-2027-0001')->first();
    $secondApplication = Application::query()->where('application_number', 'TALEM-2027-0002')->first();

    expect($firstApplication)->not->toBeNull()
        ->and($secondApplication)->not->toBeNull();

    $this->actingAs($admin)
        ->delete('/admin/applications/'.$firstApplication->id)
        ->assertRedirect('/admin/applications');

    $this->actingAs($admin)
        ->post('/admin/applications', [
            ...applicationFormPayload($academicYear, $schoolClass),
            'learner' => [
                'first_names' => 'Cara',
                'surname' => 'Nghidinwa',
                'date_of_birth' => '2020-05-17',
                'gender' => Gender::Female->value,
            ],
        ])
        ->assertRedirect();

    $this->assertModelMissing($firstApplication);
    $this->assertDatabaseHas('applications', [
        'id' => $secondApplication->id,
        'application_number' => 'TALEM-2027-0002',
    ]);
    $this->assertDatabaseHas('applications', [
        'application_number' => 'TALEM-2027-0003',
    ]);
    $this->assertDatabaseMissing('applications', [
        'application_number' => 'TALEM-2027-0001',
    ]);
});

it('keeps the application number when the application is updated', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/applications', applicationFormPayload($academicYear, $schoolClass))
        ->assertRedirect();

    $application = Application::query()->first();
    $guardian = $application?->learner?->guardians()->first();

    expect($application)->not->toBeNull()
        ->and($guardian)->not->toBeNull()
        ->and($application->application_number)->toBe('TALEM-2027-0001');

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
            'academic_year_id' => $academicYear->id,
            'school_class_id' => $schoolClass->id,
            'health_condition' => 'Updated notes',
            'financial_agreement' => [
                'payment_method' => PaymentMethod::Monthly->value,
                'amount_per_month' => '500.00',
            ],
        ])
        ->assertRedirect(route('admin.applications.show', $application));

    $this->assertDatabaseHas('applications', [
        'id' => $application->id,
        'application_number' => 'TALEM-2027-0001',
        'health_condition' => 'Updated notes',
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
    $application = Application::factory()->create();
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
            'financial_agreement' => [
                'payment_method' => PaymentMethod::Monthly->value,
                'amount_per_month' => '500.00',
            ],
        ])
        ->assertRedirect(route('admin.applications.show', $application));

    $this->assertDatabaseHas('applications', [
        'id' => $application->id,
        'school_class_id' => $application->school_class_id,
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

it('links from the application view to invoices and payments for the learner', function () {
    $admin = User::factory()->create();
    $application = Application::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.applications.show', $application))
        ->assertOk()
        ->assertSee('Invoice')
        ->assertSee('Arrears')
        ->assertSee('Payment')
        ->assertSee(route('admin.invoices.index', ['learner_id' => $application->learner_id]), false)
        ->assertSee(e(route('admin.invoices.index', ['learner_id' => $application->learner_id, 'overdue' => 1])), false)
        ->assertSee(route('admin.payments.index', ['learner_id' => $application->learner_id]), false)
        ->assertDontSee('Invoices and payments');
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

it('shows the application view as a profile card with learner details', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Helvi',
        'surname' => 'Amupolo',
        'nationality' => 'Namibian',
        'home_language' => 'Oshiwambo',
    ]);
    $application = Application::factory()->create([
        'learner_id' => $learner->id,
        'application_number' => 'TALEM-2027-0042',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.applications.show', $application))
        ->assertOk()
        ->assertSee('TALEM-2027-0042')
        ->assertSee('Helvi Amupolo')
        ->assertSee('Stack of books representing applications')
        ->assertDontSee('No profile photo uploaded')
        ->assertSee('Class enrolment')
        ->assertSee('Nationality')
        ->assertSee('Namibian')
        ->assertSee('Home language')
        ->assertSee('Oshiwambo')
        ->assertSee('Medical information')
        ->assertSee('Financial agreement')
        ->assertSee('Declaration')
        ->assertSee('Attachments')
        ->assertSee('Parent ID')
        ->assertSee('Child birth certificate');
});

it('creates an application without uploaded PDFs', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/applications', applicationFormPayload($academicYear, $schoolClass))
        ->assertRedirect();

    $application = Application::query()->first();

    expect($application)->not->toBeNull()
        ->and($application->application_form_path)->toBeNull()
        ->and($application->financial_agreement_path)->toBeNull()
        ->and($application->parent_id_document_path)->toBeNull()
        ->and($application->birth_certificate_path)->toBeNull();

    $this->actingAs($admin)
        ->get(route('admin.applications.show', $application))
        ->assertOk()
        ->assertSee('No file uploaded');
});

it('stores uploaded application form and finance agreement PDFs', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create();
    $applicationForm = UploadedFile::fake()->create('application-form.pdf', 120, 'application/pdf');
    $financialAgreement = UploadedFile::fake()->create('finance-agreement.pdf', 80, 'application/pdf');

    $this->actingAs($admin)
        ->post('/admin/applications', [
            ...applicationFormPayload($academicYear, $schoolClass),
            'application_form' => $applicationForm,
            'financial_agreement_document' => $financialAgreement,
        ])
        ->assertRedirect();

    $application = Application::query()->first();

    expect($application)->not->toBeNull()
        ->and($application->application_form_path)->not->toBeNull()
        ->and($application->financial_agreement_path)->not->toBeNull();

    Storage::disk('local')->assertExists($application->application_form_path);
    Storage::disk('local')->assertExists($application->financial_agreement_path);

    $this->actingAs($admin)
        ->get(route('admin.applications.show', $application))
        ->assertOk()
        ->assertSee('Download PDF');
});

it('stores uploaded parent ID and child birth certificate files', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/applications', [
            ...applicationFormPayload($academicYear, $schoolClass),
            'parent_id_document' => UploadedFile::fake()->image('parent-id.jpg'),
            'birth_certificate' => UploadedFile::fake()->create('birth-certificate.pdf', 90, 'application/pdf'),
        ])
        ->assertRedirect();

    $application = Application::query()->first();

    expect($application)->not->toBeNull()
        ->and($application->parent_id_document_path)->not->toBeNull()
        ->and($application->birth_certificate_path)->not->toBeNull();

    Storage::disk('local')->assertExists($application->parent_id_document_path);
    Storage::disk('local')->assertExists($application->birth_certificate_path);

    $this->actingAs($admin)
        ->get(route('admin.applications.show', $application))
        ->assertOk()
        ->assertSee('Parent ID')
        ->assertSee('Child birth certificate')
        ->assertSee('Download');
});

it('rejects a parent ID upload that is not a PDF or image', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create();

    $this->actingAs($admin)
        ->from('/admin/applications/create')
        ->post('/admin/applications', [
            ...applicationFormPayload($academicYear, $schoolClass),
            'parent_id_document' => UploadedFile::fake()->create('notes.txt', 20, 'text/plain'),
        ])
        ->assertRedirect('/admin/applications/create')
        ->assertSessionHasErrors([
            'parent_id_document' => 'The parent ID must be a PDF, JPG, PNG, or WebP file.',
        ]);

    $this->assertDatabaseCount('applications', 0);
    Storage::disk('local')->assertEmpty();
});

it('rejects a non-PDF application form upload', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create();

    $this->actingAs($admin)
        ->from('/admin/applications/create')
        ->post('/admin/applications', [
            ...applicationFormPayload($academicYear, $schoolClass),
            'application_form' => UploadedFile::fake()->create('notes.txt', 20, 'text/plain'),
        ])
        ->assertRedirect('/admin/applications/create')
        ->assertSessionHasErrors([
            'application_form' => 'The application form field must be a file of type: pdf.',
        ]);

    $this->assertDatabaseCount('applications', 0);
    Storage::disk('local')->assertEmpty();
});

it('replaces an uploaded PDF when the application is edited', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/applications', [
            ...applicationFormPayload($academicYear, $schoolClass),
            'application_form' => UploadedFile::fake()->create('original-form.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect();

    $application = Application::query()->first();
    $originalPath = $application->application_form_path;
    $guardian = Guardian::factory()->create();
    $application->learner->guardians()->sync([
        $guardian->id => [
            'relationship' => 'Mother',
            'is_primary' => true,
        ],
    ]);

    $this->actingAs($admin)
        ->put('/admin/applications/'.$application->id, [
            ...applicationFormPayload($academicYear, $schoolClass, $application->learner, $guardian),
            'application_form' => UploadedFile::fake()->create('replacement-form.pdf', 110, 'application/pdf'),
        ])
        ->assertRedirect(route('admin.applications.show', $application));

    $application->refresh();

    expect($application->application_form_path)->not->toBe($originalPath);

    Storage::disk('local')->assertMissing($originalPath);
    Storage::disk('local')->assertExists($application->application_form_path);
});

it('replaces an uploaded parent ID when the application is edited', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/applications', [
            ...applicationFormPayload($academicYear, $schoolClass),
            'parent_id_document' => UploadedFile::fake()->image('original-parent-id.jpg'),
        ])
        ->assertRedirect();

    $application = Application::query()->first();
    $originalPath = $application->parent_id_document_path;
    $guardian = Guardian::factory()->create();
    $application->learner->guardians()->sync([
        $guardian->id => [
            'relationship' => 'Mother',
            'is_primary' => true,
        ],
    ]);

    $this->actingAs($admin)
        ->put('/admin/applications/'.$application->id, [
            ...applicationFormPayload($academicYear, $schoolClass, $application->learner, $guardian),
            'parent_id_document' => UploadedFile::fake()->create('replacement-parent-id.pdf', 80, 'application/pdf'),
        ])
        ->assertRedirect(route('admin.applications.show', $application));

    $application->refresh();

    expect($application->parent_id_document_path)->not->toBe($originalPath);

    Storage::disk('local')->assertMissing($originalPath);
    Storage::disk('local')->assertExists($application->parent_id_document_path);
});

it('lets a signed-in admin download uploaded application PDFs', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $applicationFormPath = 'applications/1/application-form.pdf';
    $financialAgreementPath = 'applications/1/financial-agreement.pdf';
    Storage::disk('local')->put($applicationFormPath, 'application-form');
    Storage::disk('local')->put($financialAgreementPath, 'financial-agreement');

    $application = Application::factory()->create([
        'application_number' => 'TALEM-2027-0001',
        'application_form_path' => $applicationFormPath,
        'financial_agreement_path' => $financialAgreementPath,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.applications.documents.application-form', $application))
        ->assertDownload('TALEM-2027-0001-application-form.pdf');

    $this->actingAs($admin)
        ->get(route('admin.applications.documents.financial-agreement', $application))
        ->assertDownload('TALEM-2027-0001-financial-agreement.pdf');
});

it('lets a signed-in admin download uploaded parent ID and birth certificate files', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $parentIdPath = 'applications/1/parent-id.jpg';
    $birthCertificatePath = 'applications/1/birth-certificate.pdf';
    Storage::disk('local')->put($parentIdPath, 'parent-id');
    Storage::disk('local')->put($birthCertificatePath, 'birth-certificate');

    $application = Application::factory()->create([
        'application_number' => 'TALEM-2027-0001',
        'parent_id_document_path' => $parentIdPath,
        'birth_certificate_path' => $birthCertificatePath,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.applications.documents.parent-id', $application))
        ->assertDownload('TALEM-2027-0001-parent-id.jpg');

    $this->actingAs($admin)
        ->get(route('admin.applications.documents.birth-certificate', $application))
        ->assertDownload('TALEM-2027-0001-birth-certificate.pdf');
});

it('redirects guests away from application PDF downloads', function () {
    $application = Application::factory()->create([
        'application_form_path' => 'applications/1/application-form.pdf',
    ]);

    $this->get(route('admin.applications.documents.application-form', $application))
        ->assertRedirect('/admin/login');
});

it('returns 404 when an application PDF has not been uploaded', function () {
    $admin = User::factory()->create();
    $application = Application::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.applications.documents.application-form', $application))
        ->assertNotFound();
});

it('deletes stored PDFs when an application is deleted', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $applicationFormPath = 'applications/1/application-form.pdf';
    $financialAgreementPath = 'applications/1/financial-agreement.pdf';
    $parentIdPath = 'applications/1/parent-id.jpg';
    $birthCertificatePath = 'applications/1/birth-certificate.pdf';
    Storage::disk('local')->put($applicationFormPath, 'application-form');
    Storage::disk('local')->put($financialAgreementPath, 'financial-agreement');
    Storage::disk('local')->put($parentIdPath, 'parent-id');
    Storage::disk('local')->put($birthCertificatePath, 'birth-certificate');

    $application = Application::factory()->create([
        'application_form_path' => $applicationFormPath,
        'financial_agreement_path' => $financialAgreementPath,
        'parent_id_document_path' => $parentIdPath,
        'birth_certificate_path' => $birthCertificatePath,
    ]);

    $this->actingAs($admin)
        ->delete('/admin/applications/'.$application->id)
        ->assertRedirect('/admin/applications');

    $this->assertModelMissing($application);
    Storage::disk('local')->assertMissing($applicationFormPath);
    Storage::disk('local')->assertMissing($financialAgreementPath);
    Storage::disk('local')->assertMissing($parentIdPath);
    Storage::disk('local')->assertMissing($birthCertificatePath);
});

/**
 * @return array<string, mixed>
 */
function applicationFormPayload(
    AcademicYear $academicYear,
    SchoolClass $schoolClass,
    ?Learner $learner = null,
    ?Guardian $guardian = null,
): array {
    return [
        'learner' => [
            'id' => $learner?->id,
            'first_names' => $learner?->first_names ?? 'Anna',
            'surname' => $learner?->surname ?? 'Shilongo',
            'date_of_birth' => $learner?->date_of_birth?->toDateString() ?? '2020-03-15',
            'gender' => $learner?->gender?->value ?? Gender::Female->value,
        ],
        'primary_guardian' => [
            'id' => $guardian?->id,
            'first_names' => $guardian?->first_names ?? 'Maria',
            'surname' => $guardian?->surname ?? 'Shilongo',
        ],
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
        'financial_agreement' => [
            'payment_method' => PaymentMethod::Monthly->value,
            'amount_per_month' => '500.00',
        ],
    ];
}
