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

function learnerWithArrearsInvoices(): Learner
{
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
        'student_number' => 'EF061',
    ]);
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $application = Application::factory()->enrolled()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => SchoolClass::factory()->create()->id,
    ]);

    Invoice::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'January 2027 monthly fee',
        'amount' => '500.00',
        'due_on' => '2027-01-05',
        'status' => InvoiceStatus::Unpaid,
    ]);
    Invoice::factory()->paid()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'December 2026 monthly fee',
        'amount' => '500.00',
        'due_on' => '2026-12-05',
    ]);
    Invoice::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'March 2027 monthly fee',
        'amount' => '500.00',
        'due_on' => '2027-03-05',
        'status' => InvoiceStatus::Unpaid,
        'period_start' => '2027-03-01',
        'period_end' => '2027-03-31',
    ]);

    $partialInvoice = Invoice::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'description' => 'February 2027 monthly fee',
        'amount' => '500.00',
        'due_on' => '2027-02-05',
        'status' => InvoiceStatus::Partial,
        'period_start' => '2027-02-01',
        'period_end' => '2027-02-28',
    ]);
    $payment = Payment::factory()->create([
        'learner_id' => $learner->id,
        'amount' => '200.00',
        'reference' => 'EF061/01',
    ]);
    PaymentAllocation::factory()->create([
        'payment_id' => $payment->id,
        'invoice_id' => $partialInvoice->id,
        'amount' => '200.00',
    ]);

    return $learner;
}

function arrearsPdfText(string $pdf): string
{
    $text = str_replace("\0", '', $pdf);

    preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $matches);

    foreach ($matches[1] as $stream) {
        $decoded = @gzuncompress($stream);

        if ($decoded === false) {
            $decoded = @gzinflate($stream);
        }

        if (is_string($decoded)) {
            $text .= str_replace("\0", '', $decoded);
        }
    }

    return $text;
}

it('shows download arrears when the learner has overdue invoices', function () {
    $this->travelTo('2027-02-06');
    $admin = User::factory()->create();
    $learner = learnerWithArrearsInvoices();

    $this->actingAs($admin)
        ->get('/admin/learners/'.$learner->id)
        ->assertOk()
        ->assertSee('Download arrears')
        ->assertSee(route('admin.learners.arrears', $learner), false);
});

it('hides download arrears when the learner has no arrears', function () {
    $this->travelTo('2027-02-06');
    $admin = User::factory()->create();
    $learner = Learner::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/learners/'.$learner->id)
        ->assertOk()
        ->assertDontSee('Download arrears');
});

it('redirects guests away from arrears downloads', function () {
    $learner = Learner::factory()->create();

    $this->get('/admin/learners/'.$learner->id.'/arrears')
        ->assertRedirect('/admin/login');
});

it('lets staff download the learner arrears pdf', function () {
    $this->travelTo('2027-02-06');
    $admin = User::factory()->create();
    $learner = learnerWithArrearsInvoices();

    $this->actingAs($admin)
        ->get('/admin/learners/'.$learner->id.'/arrears')
        ->assertOk()
        ->assertDownload('EF061-arrears.pdf');
});

it('returns not found when a learner has no arrears to download', function () {
    $this->travelTo('2027-02-06');
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'student_number' => 'EF061',
    ]);

    $this->actingAs($admin)
        ->get('/admin/learners/'.$learner->id.'/arrears')
        ->assertNotFound();
});

it('puts arrears heading, outstanding fees, amount still due, and total on the pdf', function () {
    $this->travelTo('2027-02-06 07:45:00');
    $admin = User::factory()->create();
    $learner = learnerWithArrearsInvoices();

    $response = $this->actingAs($admin)
        ->get('/admin/learners/'.$learner->id.'/arrears');

    $response
        ->assertOk()
        ->assertDownload('EF061-arrears.pdf');

    $text = arrearsPdfText($response->streamedContent());

    expect($text)
        ->toContain('Arrears')
        ->toContain('Outstanding Fee')
        ->toContain('Anna Shilongo')
        ->toContain('January 2027 monthly fee')
        ->toContain('February 2027 monthly fee')
        ->toContain('N$500,00')
        ->toContain('N$300,00')
        ->toContain('N$800,00')
        ->toContain('06/02/27')
        ->not->toContain('December 2026 monthly fee')
        ->not->toContain('March 2027 monthly fee');

    expect(strpos($text, 'January 2027 monthly fee'))
        ->toBeLessThan(strpos($text, 'February 2027 monthly fee'));
});
