<?php

use App\Actions\GenerateLearnerInvoices;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\FeeSchedule;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\Payment;
use App\Models\PaymentAllocation;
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

    expect(Invoice::query()->where('application_id', $application->id)->count())->toBe(18);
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

    expect(Invoice::query()->where('application_id', $application->id)->count())->toBe(9);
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

it('uses the re-registration price for the registration fee invoice', function () {
    $admin = User::factory()->create();
    $firstYear = AcademicYear::factory()->create([
        'name' => '2026',
        'starts_on' => '2026-01-01',
        'ends_on' => '2026-12-31',
    ]);
    $nextYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $schoolClass = SchoolClass::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
        'date_of_birth' => '2020-03-15',
        'gender' => Gender::Female,
    ]);

    $this->actingAs($admin)
        ->post('/admin/applications', [
            ...enrolledApplicationPayload($firstYear, $schoolClass, PaymentMethod::Monthly, '500.00'),
            'learner' => [
                'id' => $learner->id,
                'first_names' => $learner->first_names,
                'surname' => $learner->surname,
                'date_of_birth' => $learner->date_of_birth->toDateString(),
                'gender' => $learner->gender->value,
            ],
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post('/admin/applications', [
            ...enrolledApplicationPayload($nextYear, $schoolClass, PaymentMethod::Monthly, '500.00'),
            'learner' => [
                'id' => $learner->id,
                'first_names' => $learner->first_names,
                'surname' => $learner->surname,
                'date_of_birth' => $learner->date_of_birth->toDateString(),
                'gender' => $learner->gender->value,
            ],
            'is_reregistration' => '1',
        ])
        ->assertRedirect();

    $nextApplication = Application::query()->where('academic_year_id', $nextYear->id)->first();

    $this->assertDatabaseHas('invoices', [
        'application_id' => $nextApplication->id,
        'code' => 'registration_fee',
        'amount' => '50.00',
        'description' => 'Registration fee',
    ]);
});

it('creates missing extra invoices for a current learner without rewriting tuition', function () {
    $learner = Learner::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $application = Application::factory()->enrolled()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $academicYear->id,
        'starts_on' => '2027-01-13',
    ]);
    Invoice::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'January 2027 monthly fee',
        'amount' => '500.00',
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);

    app(GenerateLearnerInvoices::class)->handle($application->refresh());

    expect(Invoice::query()->where('application_id', $application->id)->tuition()->count())->toBe(1);
    expect(Invoice::query()->where('application_id', $application->id)->schoolListFee()->count())->toBe(6);
    $this->assertDatabaseHas('invoices', [
        'application_id' => $application->id,
        'description' => 'January 2027 monthly fee',
        'amount' => '500.00',
    ]);
    $this->assertDatabaseHas('invoices', [
        'application_id' => $application->id,
        'code' => 'school_uniform',
        'amount' => '200.00',
    ]);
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

    expect(Invoice::query()->where('application_id', $application->id)->count())->toBe(18);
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

it('shows only overdue unpaid invoices when the overdue filter is on', function () {
    $this->travelTo('2027-02-06');

    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create();
    $learner = Learner::factory()->create();
    $application = Application::factory()->enrolled()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
    ]);

    Invoice::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'January 2027 monthly fee',
        'due_on' => '2027-01-05',
        'status' => InvoiceStatus::Unpaid,
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);
    Invoice::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'March 2027 monthly fee',
        'due_on' => '2027-03-05',
        'status' => InvoiceStatus::Unpaid,
        'period_start' => '2027-03-01',
        'period_end' => '2027-03-31',
    ]);

    $this->actingAs($admin)
        ->get('/admin/invoices?overdue=1')
        ->assertOk()
        ->assertSee('January 2027 monthly fee')
        ->assertSee('Overdue only')
        ->assertDontSee('March 2027 monthly fee');
});

it('hides paid invoices from the overdue filter even when the due date has passed', function () {
    $this->travelTo('2027-02-06');

    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create();
    $learner = Learner::factory()->create();
    $application = Application::factory()->enrolled()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
    ]);

    Invoice::factory()->paid()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'Paid January 2027 monthly fee',
        'due_on' => '2027-01-05',
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);
    Invoice::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'Unpaid February 2027 monthly fee',
        'due_on' => '2027-02-05',
        'status' => InvoiceStatus::Unpaid,
        'period_start' => '2027-02-01',
        'period_end' => '2027-02-28',
    ]);

    $this->actingAs($admin)
        ->get('/admin/invoices?overdue=1')
        ->assertOk()
        ->assertSee('Unpaid February 2027 monthly fee')
        ->assertDontSee('Paid January 2027 monthly fee');
});

it('shows only the selected learner overdue invoices', function () {
    $this->travelTo('2027-02-06');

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
        'due_on' => '2027-01-05',
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);
    Invoice::factory()->create([
        'learner_id' => $anna->id,
        'application_id' => $annaApplication->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'Anna March 2027 monthly fee',
        'due_on' => '2027-03-05',
        'period_start' => '2027-03-01',
        'period_end' => '2027-03-31',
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
        'due_on' => '2027-01-05',
    ]);

    $this->actingAs($admin)
        ->get('/admin/invoices?learner_id='.$anna->id.'&overdue=1')
        ->assertOk()
        ->assertSee('Anna January 2027 monthly fee')
        ->assertDontSee('Anna March 2027 monthly fee')
        ->assertDontSee('Ben January 2027 monthly fee');
});

it('shows summary cards for the filtered invoices list', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $januaryInvoice = Invoice::factory()->create([
        'learner_id' => $learner->id,
        'description' => 'Anna January 2027 monthly fee',
        'amount' => '500.00',
        'status' => InvoiceStatus::Partial,
    ]);
    Invoice::factory()->create([
        'learner_id' => $learner->id,
        'description' => 'Anna February 2027 monthly fee',
        'amount' => '150.00',
    ]);
    Invoice::factory()->create([
        'description' => 'Other learner monthly fee',
        'amount' => '300.00',
    ]);
    $payment = Payment::factory()->create([
        'learner_id' => $learner->id,
        'amount' => '200.00',
        'received_by_user_id' => $admin->id,
    ]);
    PaymentAllocation::factory()->create([
        'payment_id' => $payment->id,
        'invoice_id' => $januaryInvoice->id,
        'amount' => '200.00',
    ]);

    $this->actingAs($admin)
        ->get('/admin/invoices?learner_id='.$learner->id)
        ->assertOk()
        ->assertSee('Records')
        ->assertSee('Total Amount')
        ->assertSee('Total Due amount')
        ->assertSee('N$ 650.00')
        ->assertSee('N$ 450.00')
        ->assertDontSee('N$ 950.00')
        ->assertDontSee('Other learner monthly fee');
});

it('keeps the full invoice totals on later pages', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create();

    foreach (range(1, 16) as $index) {
        Invoice::factory()->create([
            'learner_id' => $learner->id,
            'description' => 'Paged invoice '.$index,
            'amount' => '100.00',
            'due_on' => '2027-01-05',
        ]);
    }

    $this->actingAs($admin)
        ->get('/admin/invoices?learner_id='.$learner->id.'&page=2')
        ->assertOk()
        ->assertSee('Paged invoice 16')
        ->assertSee('N$ 1600.00');
});

it('makes each invoice table row open the invoice page', function () {
    $admin = User::factory()->create();
    $invoice = Invoice::factory()->create([
        'description' => 'Clickable invoice row',
    ]);

    $this->actingAs($admin)
        ->get('/admin/invoices')
        ->assertOk()
        ->assertSee('data-row-href="'.route('admin.invoices.show', $invoice).'"', false);
});

it('shows run report, download csv, and clear filters on the invoices page', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/invoices')
        ->assertOk()
        ->assertSee('Run report')
        ->assertSee('Download CSV')
        ->assertSee('Clear filters')
        ->assertSee(route('admin.invoices.index'), false)
        ->assertDontSee('>Filter</button>', false);
});

it('downloads the invoices list as csv', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    Invoice::factory()->create([
        'learner_id' => $learner->id,
        'description' => 'Anna January 2027 monthly fee',
        'amount' => '500.00',
    ]);

    $response = $this->actingAs($admin)
        ->get('/admin/invoices?export=1');

    $response
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    expect($response->streamedContent())
        ->toContain('Anna January 2027 monthly fee')
        ->toContain('500.00');
});

it('downloads only the selected learner invoices as csv', function () {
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

    $response = $this->actingAs($admin)
        ->get('/admin/invoices?learner_id='.$anna->id.'&export=1');

    $response
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    expect($response->streamedContent())
        ->toContain('Anna January 2027 monthly fee')
        ->not->toContain('Ben January 2027 monthly fee');
});

it('sorts the invoices table by description', function (string $direction, array $order) {
    $admin = User::factory()->create();
    Invoice::factory()->create(['description' => 'Zulu monthly fee']);
    Invoice::factory()->create(['description' => 'Alpha monthly fee']);

    $this->actingAs($admin)
        ->get('/admin/invoices?sort=description&direction='.$direction)
        ->assertOk()
        ->assertSeeInOrder($order);
})->with([
    'ascending' => ['asc', ['Alpha monthly fee', 'Zulu monthly fee']],
    'descending' => ['desc', ['Zulu monthly fee', 'Alpha monthly fee']],
]);

it('ignores an unknown invoices table sort column', function () {
    $admin = User::factory()->create();
    Invoice::factory()->create([
        'description' => 'Later due invoice',
        'due_on' => '2027-02-05',
    ]);
    Invoice::factory()->create([
        'description' => 'Earlier due invoice',
        'due_on' => '2027-01-05',
    ]);

    $this->actingAs($admin)
        ->get('/admin/invoices?sort=health_condition&direction=desc')
        ->assertOk()
        ->assertSeeInOrder(['Earlier due invoice', 'Later due invoice']);
});
