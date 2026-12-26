<?php

use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\FeeSchedule;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\SchoolClass;
use App\Models\User;

function enrolledApplicationPayload(AcademicYear $academicYear, SchoolClass $schoolClass, PaymentMethod $paymentMethod, string $amount): array
{
    return [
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
        'financial_agreement' => [
            'payment_method' => $paymentMethod->value,
            'amount_per_month' => $amount,
            'payment_starts_on' => '2027-01-05',
        ],
    ];
}

it('creates monthly invoices when a new application is saved', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $schoolClass = SchoolClass::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/applications', enrolledApplicationPayload($academicYear, $schoolClass, PaymentMethod::Monthly, '500.00'))
        ->assertRedirect();

    $application = Application::query()->first();

    expect(Invoice::query()->where('application_id', $application->id)->count())->toBe(12);
    $this->assertDatabaseHas('invoices', [
        'application_id' => $application->id,
        'description' => 'January 2027 monthly fee',
        'amount' => '500.00',
        'status' => InvoiceStatus::Unpaid->value,
    ]);
});

it('creates three term invoices when a full-term learner is enrolled', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $schoolClass = SchoolClass::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/applications', enrolledApplicationPayload($academicYear, $schoolClass, PaymentMethod::FullTerm, '2000.00'))
        ->assertRedirect();

    $application = Application::query()->first();

    expect(Invoice::query()->where('application_id', $application->id)->count())->toBe(3);
    $this->assertDatabaseHas('invoices', [
        'application_id' => $application->id,
        'description' => 'Term 1 2027 fee',
        'amount' => '2000.00',
    ]);
});

it('uses the academic year fee schedule due day when creating invoices', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $schoolClass = SchoolClass::factory()->create();
    FeeSchedule::factory()->create([
        'academic_year_id' => $academicYear->id,
        'due_day' => 10,
    ]);

    $this->actingAs($admin)
        ->post('/admin/applications', enrolledApplicationPayload($academicYear, $schoolClass, PaymentMethod::Monthly, '500.00'))
        ->assertRedirect();

    $application = Application::query()->first();
    $invoice = Invoice::query()
        ->where('application_id', $application->id)
        ->where('description', 'January 2027 monthly fee')
        ->first();

    expect($invoice)->not->toBeNull();
    expect($invoice->due_on->toDateString())->toBe('2027-01-10');
});

it('does not duplicate invoices when an enrolled application is saved again', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $schoolClass = SchoolClass::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/applications', enrolledApplicationPayload($academicYear, $schoolClass, PaymentMethod::Monthly, '500.00'))
        ->assertRedirect();

    $application = Application::query()->with('learner')->first();

    $this->actingAs($admin)
        ->put('/admin/applications/'.$application->id, [
            'learner' => [
                'id' => $application->learner_id,
                'first_names' => $application->learner->first_names,
                'surname' => $application->learner->surname,
                'date_of_birth' => $application->learner->date_of_birth->toDateString(),
                'gender' => $application->learner->gender->value,
            ],
            'primary_guardian' => [
                'first_names' => 'Maria',
                'surname' => 'Shilongo',
            ],
            'academic_year_id' => $academicYear->id,
            'school_class_id' => $schoolClass->id,
            'financial_agreement' => [
                'payment_method' => PaymentMethod::Monthly->value,
                'amount_per_month' => '550.00',
                'payment_starts_on' => '2027-01-05',
            ],
        ])
        ->assertRedirect();

    expect(Invoice::query()->where('application_id', $application->id)->count())->toBe(12);
    $this->assertDatabaseHas('invoices', [
        'application_id' => $application->id,
        'amount' => '500.00',
    ]);
    $this->assertDatabaseMissing('invoices', [
        'application_id' => $application->id,
        'amount' => '550.00',
    ]);
});

it('filters the invoices table by the selected learner', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create();

    $anna = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $annaApplication = Application::factory()->enrolled()->create([
        'learner_id' => $anna->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
    ]);
    Invoice::factory()->create([
        'learner_id' => $anna->id,
        'application_id' => $annaApplication->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'Anna January 2027 monthly fee',
    ]);

    $ben = Learner::factory()->create([
        'first_names' => 'Ben',
        'surname' => 'Amutenya',
    ]);
    $benApplication = Application::factory()->enrolled()->create([
        'learner_id' => $ben->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
    ]);
    Invoice::factory()->create([
        'learner_id' => $ben->id,
        'application_id' => $benApplication->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'Ben January 2027 monthly fee',
    ]);

    $this->actingAs($admin)
        ->get('/admin/invoices?learner_id='.$anna->id)
        ->assertOk()
        ->assertSee('Anna January 2027 monthly fee')
        ->assertDontSee('Ben January 2027 monthly fee');
});
