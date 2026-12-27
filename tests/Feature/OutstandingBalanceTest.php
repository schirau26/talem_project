<?php

use App\Enums\InvoiceStatus;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\SchoolClass;
use App\Models\User;

it('redirects guests away from outstanding balances', function () {
    $this->get('/admin/outstanding')
        ->assertRedirect('/admin/login');
});

it('excludes future invoices from outstanding totals', function () {
    $this->travelTo('2027-01-20');
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $schoolClass = SchoolClass::factory()->create(['name' => 'Grade 1']);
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
        'amount' => '500.00',
        'due_on' => '2027-01-05',
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);
    Invoice::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'February 2027 monthly fee',
        'amount' => '750.00',
        'due_on' => '2027-02-05',
        'period_start' => '2027-02-01',
        'period_end' => '2027-02-28',
    ]);

    $this->actingAs($admin)
        ->get('/admin/outstanding')
        ->assertOk()
        ->assertSee('School Overview')
        ->assertSee('N$ 500.00')
        ->assertSee('Future billed')
        ->assertSee('N$ 750.00')
        ->assertDontSee('Learners outstanding for')
        ->assertDontSee('January 2027 monthly fee')
        ->assertDontSee('February 2027 monthly fee');
});

it('shows a selected learner with zero started bills', function () {
    $this->travelTo('2026-12-24');
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $application = Application::factory()->enrolled()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => SchoolClass::factory()->create(['name' => 'Grade 1'])->id,
    ]);
    Invoice::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'January 2027 monthly fee',
        'amount' => '500.00',
        'due_on' => '2027-01-05',
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);

    $this->actingAs($admin)
        ->get('/admin/outstanding?learner_id='.$learner->id)
        ->assertOk()
        ->assertSee('Anna Shilongo')
        ->assertSee('Bills for this learner through the selected month.')
        ->assertSee('N$ 0.00')
        ->assertDontSee('January 2027 monthly fee');
});

it('shows outstanding totals for a past month', function () {
    $this->travelTo('2027-02-10');
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $application = Application::factory()->enrolled()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => SchoolClass::factory()->create(['name' => 'Grade 1'])->id,
    ]);
    Invoice::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'January 2027 monthly fee',
        'amount' => '500.00',
        'due_on' => '2027-01-05',
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);
    Invoice::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'February 2027 monthly fee',
        'amount' => '500.00',
        'due_on' => '2027-02-05',
        'period_start' => '2027-02-01',
        'period_end' => '2027-02-28',
    ]);

    $this->actingAs($admin)
        ->get('/admin/outstanding?month=2027-01')
        ->assertOk()
        ->assertSee('N$ 500.00')
        ->assertSee('Future billed')
        ->assertDontSee('Learners outstanding for January 2027')
        ->assertDontSee('January 2027 monthly fee')
        ->assertDontSee('February 2027 monthly fee');
});

it('shows outstanding totals for a future month', function () {
    $this->travelTo('2026-12-24');
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $application = Application::factory()->enrolled()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => SchoolClass::factory()->create(['name' => 'Grade 1'])->id,
    ]);
    Invoice::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'January 2027 monthly fee',
        'amount' => '500.00',
        'due_on' => '2027-01-05',
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);
    Invoice::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'February 2027 monthly fee',
        'amount' => '750.00',
        'due_on' => '2027-02-05',
        'period_start' => '2027-02-01',
        'period_end' => '2027-02-28',
    ]);

    $this->actingAs($admin)
        ->get('/admin/outstanding?month=2027-01')
        ->assertOk()
        ->assertSee('N$ 500.00')
        ->assertSee('Future billed')
        ->assertSee('N$ 750.00')
        ->assertDontSee('Learners outstanding for January 2027')
        ->assertDontSee('January 2027 monthly fee')
        ->assertDontSee('February 2027 monthly fee');
});

it('includes unpaid and partial invoices in outstanding totals and excludes fully paid invoices', function () {
    $this->travelTo('2027-01-20');
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $schoolClass = SchoolClass::factory()->create(['name' => 'Grade 1']);

    $unpaidLearner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $unpaidApplication = Application::factory()->enrolled()->create([
        'learner_id' => $unpaidLearner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
    ]);
    Invoice::factory()->create([
        'learner_id' => $unpaidLearner->id,
        'application_id' => $unpaidApplication->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'January 2027 monthly fee',
        'amount' => '500.00',
        'due_on' => '2027-01-05',
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);

    $partialLearner = Learner::factory()->create([
        'first_names' => 'Ben',
        'surname' => 'Amutenya',
    ]);
    $partialApplication = Application::factory()->enrolled()->create([
        'learner_id' => $partialLearner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
    ]);
    $partialInvoice = Invoice::factory()->create([
        'learner_id' => $partialLearner->id,
        'application_id' => $partialApplication->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'January 2027 monthly fee',
        'amount' => '500.00',
        'due_on' => '2027-01-05',
        'status' => InvoiceStatus::Partial,
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);
    $partialPayment = Payment::factory()->create([
        'learner_id' => $partialLearner->id,
        'amount' => '200.00',
        'received_by_user_id' => $admin->id,
    ]);
    PaymentAllocation::factory()->create([
        'payment_id' => $partialPayment->id,
        'invoice_id' => $partialInvoice->id,
        'amount' => '200.00',
    ]);

    $paidLearner = Learner::factory()->create([
        'first_names' => 'Cara',
        'surname' => 'Nghipandulwa',
    ]);
    $paidApplication = Application::factory()->enrolled()->create([
        'learner_id' => $paidLearner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
    ]);
    $paidInvoice = Invoice::factory()->paid()->create([
        'learner_id' => $paidLearner->id,
        'application_id' => $paidApplication->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'Cara January 2027 monthly fee',
        'amount' => '500.00',
        'due_on' => '2027-01-05',
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);
    $paidPayment = Payment::factory()->create([
        'learner_id' => $paidLearner->id,
        'amount' => '500.00',
        'received_by_user_id' => $admin->id,
    ]);
    PaymentAllocation::factory()->create([
        'payment_id' => $paidPayment->id,
        'invoice_id' => $paidInvoice->id,
        'amount' => '500.00',
    ]);

    $this->actingAs($admin)
        ->get('/admin/outstanding')
        ->assertOk()
        ->assertSee('N$ 1500.00')
        ->assertSee('N$ 700.00')
        ->assertSee('N$ 800.00')
        ->assertDontSee('Cara January 2027 monthly fee');
});

it('changes totals when a class is selected', function () {
    $this->travelTo('2027-01-20');
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $gradeOne = SchoolClass::factory()->create(['name' => 'Grade 1']);
    $gradeTwo = SchoolClass::factory()->create(['name' => 'Grade 2']);

    $gradeOneLearner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $gradeOneApplication = Application::factory()->enrolled()->create([
        'learner_id' => $gradeOneLearner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $gradeOne->id,
    ]);
    Invoice::factory()->create([
        'learner_id' => $gradeOneLearner->id,
        'application_id' => $gradeOneApplication->id,
        'academic_year_id' => $academicYear->id,
        'amount' => '500.00',
        'due_on' => '2027-01-05',
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);

    $gradeTwoLearner = Learner::factory()->create([
        'first_names' => 'Ben',
        'surname' => 'Amutenya',
    ]);
    $gradeTwoApplication = Application::factory()->enrolled()->create([
        'learner_id' => $gradeTwoLearner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $gradeTwo->id,
    ]);
    Invoice::factory()->create([
        'learner_id' => $gradeTwoLearner->id,
        'application_id' => $gradeTwoApplication->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'Ben January 2027 monthly fee',
        'amount' => '800.00',
        'due_on' => '2027-01-05',
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);

    $this->actingAs($admin)
        ->get('/admin/outstanding?school_class_id='.$gradeOne->id)
        ->assertOk()
        ->assertSee('Selected class')
        ->assertSee('N$ 500.00')
        ->assertSee('N$ 1300.00')
        ->assertDontSee('Ben January 2027 monthly fee');
});

it('shows a selected learner outstanding amount', function () {
    $this->travelTo('2027-01-20');
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $schoolClass = SchoolClass::factory()->create(['name' => 'Grade 1']);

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
        'amount' => '500.00',
        'due_on' => '2027-01-05',
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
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
        'amount' => '800.00',
        'due_on' => '2027-01-05',
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);

    $this->actingAs($admin)
        ->get('/admin/outstanding?learner_id='.$anna->id)
        ->assertOk()
        ->assertSee('Anna Shilongo')
        ->assertSee('N$ 500.00')
        ->assertSee('N$ 1300.00')
        ->assertDontSee('Ben January 2027 monthly fee');
});

it('shows school generated collected outstanding and collection rate', function () {
    $this->travelTo('2027-01-20');
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $application = Application::factory()->enrolled()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => SchoolClass::factory()->create(['name' => 'Grade 1'])->id,
    ]);
    $invoice = Invoice::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'amount' => '1000.00',
        'due_on' => '2027-01-05',
        'status' => InvoiceStatus::Partial,
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);
    $payment = Payment::factory()->create([
        'learner_id' => $learner->id,
        'amount' => '250.00',
        'received_by_user_id' => $admin->id,
    ]);
    PaymentAllocation::factory()->create([
        'payment_id' => $payment->id,
        'invoice_id' => $invoice->id,
        'amount' => '250.00',
    ]);

    $this->actingAs($admin)
        ->get('/admin/outstanding')
        ->assertOk()
        ->assertSee('Generated so far')
        ->assertSee('N$ 1000.00')
        ->assertSee('Collected so far')
        ->assertSee('N$ 250.00')
        ->assertSee('Outstanding')
        ->assertSee('N$ 750.00')
        ->assertSee('Collection rate')
        ->assertSee('25.00%');
});

it('downloads the outstanding learner list as csv', function () {
    $this->travelTo('2027-01-20');
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $application = Application::factory()->enrolled()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => SchoolClass::factory()->create(['name' => 'Grade 1'])->id,
    ]);
    Invoice::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'January 2027 monthly fee',
        'amount' => '500.00',
        'due_on' => '2027-01-05',
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);

    $response = $this->actingAs($admin)
        ->get('/admin/outstanding?export=1');

    $response
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8')
        ->assertStreamed();

    expect($response->streamedContent())->toContain('Anna Shilongo');
});

it('rejects an invalid month format', function () {
    $this->travelTo('2027-01-20');
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->from('/admin/outstanding')
        ->get('/admin/outstanding?month=January')
        ->assertRedirect('/admin/outstanding')
        ->assertInvalid([
            'month' => 'The month field must match the format Y-m.',
        ]);
});

it('escapes a learner name in the outstanding filter', function () {
    $this->travelTo('2027-01-20');
    $admin = User::factory()->create();
    Learner::factory()->create([
        'first_names' => "<script>alert('xss')</script>",
        'surname' => 'Shilongo',
    ]);

    $this->actingAs($admin)
        ->get('/admin/outstanding')
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', false)
        ->assertDontSee("<script>alert('xss')</script>", false);
});

it('shows school overview this-month totals from bills and recorded payments', function () {
    $this->travelTo('2027-01-20');
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $application = Application::factory()->enrolled()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => SchoolClass::factory()->create(['name' => 'Grade 1'])->id,
    ]);
    $invoice = Invoice::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'amount' => '800.00',
        'due_on' => '2027-01-05',
        'status' => InvoiceStatus::Partial,
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);
    $payment = Payment::factory()->create([
        'learner_id' => $learner->id,
        'amount' => '300.00',
        'paid_on' => '2027-01-12',
        'received_by_user_id' => $admin->id,
    ]);
    PaymentAllocation::factory()->create([
        'payment_id' => $payment->id,
        'invoice_id' => $invoice->id,
        'amount' => '300.00',
    ]);

    $this->actingAs($admin)
        ->get('/admin/outstanding')
        ->assertOk()
        ->assertSee('Expected this month')
        ->assertSee('N$ 800.00')
        ->assertSee('Collected on bills')
        ->assertSee('N$ 300.00')
        ->assertSee('Still due this month')
        ->assertSee('N$ 500.00')
        ->assertSee('Cash received this month')
        ->assertSee('N$ 300.00');
});

it('shows remaining-year forecast figures from started and future invoices', function () {
    $this->travelTo('2027-01-20');
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $application = Application::factory()->enrolled()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => SchoolClass::factory()->create(['name' => 'Grade 1'])->id,
    ]);
    $invoice = Invoice::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'amount' => '500.00',
        'due_on' => '2027-01-05',
        'status' => InvoiceStatus::Partial,
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);
    Invoice::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'February 2027 monthly fee',
        'amount' => '750.00',
        'due_on' => '2027-02-05',
        'period_start' => '2027-02-01',
        'period_end' => '2027-02-28',
    ]);
    $payment = Payment::factory()->create([
        'learner_id' => $learner->id,
        'amount' => '250.00',
        'paid_on' => '2027-01-10',
        'received_by_user_id' => $admin->id,
    ]);
    PaymentAllocation::factory()->create([
        'payment_id' => $payment->id,
        'invoice_id' => $invoice->id,
        'amount' => '250.00',
    ]);

    $this->actingAs($admin)
        ->get('/admin/outstanding')
        ->assertOk()
        ->assertSee('Future billed')
        ->assertSee('N$ 750.00')
        ->assertSee('Remaining expected')
        ->assertSee('N$ 1000.00')
        ->assertSee('Year-end cash estimate')
        ->assertSee('N$ 750.00')
        ->assertSee('Run-rate guide');
});

it('shows a clear filters button on school overview', function () {
    $this->travelTo('2027-01-20');
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/outstanding?month=2027-01')
        ->assertOk()
        ->assertSee('Clear filters')
        ->assertSee(route('admin.outstanding.index'), false);
});

it('shows the selected month on overview card labels', function () {
    $this->travelTo('2027-02-10');
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/outstanding?month=2027-01')
        ->assertOk()
        ->assertSee('Generated so far (January 2027)')
        ->assertSee('Expected this month (January 2027)')
        ->assertSee('Cash this month (January 2027)')
        ->assertSee('Future billed (January 2027)')
        ->assertDontSee('Generated so far (February 2027)');
});

it('does not show follow-up learner lists on school overview', function () {
    $this->travelTo('2027-01-20');
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $schoolClass = SchoolClass::factory()->create(['name' => 'Grade 1']);
    $application = Application::factory()->enrolled()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
    ]);
    Invoice::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'amount' => '500.00',
        'due_on' => '2027-01-05',
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);

    $this->actingAs($admin)
        ->get('/admin/outstanding')
        ->assertOk()
        ->assertDontSee('Top outstanding learners')
        ->assertDontSee('This month unpaid or partial')
        ->assertSee('Class breakdown')
        ->assertSee('data-row-href="'.route('admin.outstanding.index', ['school_class_id' => $schoolClass->id]).'"', false);
});

it('sorts the school overview class breakdown by outstanding', function () {
    $this->travelTo('2027-01-20');
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $lowClass = SchoolClass::factory()->create(['name' => 'Low owing class']);
    $highClass = SchoolClass::factory()->create(['name' => 'High owing class']);
    $lowLearner = Learner::factory()->create();
    $highLearner = Learner::factory()->create();
    $lowApplication = Application::factory()->enrolled()->create([
        'learner_id' => $lowLearner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $lowClass->id,
    ]);
    $highApplication = Application::factory()->enrolled()->create([
        'learner_id' => $highLearner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $highClass->id,
    ]);
    Invoice::factory()->create([
        'learner_id' => $lowLearner->id,
        'application_id' => $lowApplication->id,
        'academic_year_id' => $academicYear->id,
        'amount' => '100.00',
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);
    Invoice::factory()->create([
        'learner_id' => $highLearner->id,
        'application_id' => $highApplication->id,
        'academic_year_id' => $academicYear->id,
        'amount' => '900.00',
        'period_start' => '2027-01-01',
        'period_end' => '2027-01-31',
    ]);

    $this->actingAs($admin)
        ->get('/admin/outstanding?month=2027-01&sort=outstanding&direction=desc')
        ->assertOk()
        ->assertSeeInOrder(['High owing class', 'Low owing class']);
});
