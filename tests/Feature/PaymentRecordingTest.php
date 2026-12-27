<?php

use App\Actions\AssignLearnerStudentNumber;
use App\Actions\GenerateLearnerInvoices;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\FinancialAgreement;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\User;

function enrolledLearnerWithMonthlyInvoices(): array
{
    seedReceivedPaymentMethods();

    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $guardian = Guardian::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
    ]);
    $learner->guardians()->attach($guardian->id, [
        'relationship' => 'Mother',
        'is_primary' => true,
    ]);
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $schoolClass = SchoolClass::factory()->nursery()->create();
    $application = Application::factory()->enrolled()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
    ]);
    FinancialAgreement::factory()->create([
        'application_id' => $application->id,
        'payment_method' => PaymentMethod::Monthly,
        'amount_per_month' => '500.00',
        'payment_starts_on' => '2027-01-05',
    ]);

    app(GenerateLearnerInvoices::class)->handle($application->refresh());
    app(AssignLearnerStudentNumber::class)->handle($learner->refresh());

    return [$learner->fresh(), $guardian, $application];
}

it('redirects guests away from the payments table', function () {
    $this->get('/admin/payments')
        ->assertRedirect('/admin/login');
});

it('records a cash payment and reduces the learner balance', function () {
    $this->travelTo('2027-01-10');
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerWithMonthlyInvoices();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '500.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2027-01-10',
            'items' => schoolFeePaymentItems(),
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('payments', [
        'learner_id' => $learner->id,
        'amount' => '500.00',
        'payment_method_id' => receivedPaymentMethodId(),
        'status' => PaymentStatus::Recorded->value,
    ]);

    $january = Invoice::query()
        ->where('learner_id', $learner->id)
        ->tuition()
        ->where('description', 'January 2027 monthly fee')
        ->first();

    expect($january->fresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($learner->fresh()->balance())->toBe('7250.00');
});

it('marks an invoice partial when the payment is smaller than the amount due', function () {
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerWithMonthlyInvoices();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '200.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2027-01-10',
            'items' => schoolFeePaymentItems(),
        ])
        ->assertRedirect();

    $january = Invoice::query()
        ->where('learner_id', $learner->id)
        ->tuition()
        ->where('description', 'January 2027 monthly fee')
        ->first();

    expect($january->fresh()->status)->toBe(InvoiceStatus::Partial);
});

it('records an eft payment without a typed reference', function () {
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerWithMonthlyInvoices();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '500.00',
            'method' => receivedPaymentMethodId('EFT'),
            'paid_on' => '2027-01-10',
            'items' => schoolFeePaymentItems(),
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('payments', [
        'learner_id' => $learner->id,
        'reference' => $learner->student_number.'/01',
        'payment_method_id' => receivedPaymentMethodId('EFT'),
    ]);
});

it('gives the first payment the student number and 01', function () {
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerWithMonthlyInvoices();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '500.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2027-01-10',
            'items' => schoolFeePaymentItems(),
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('payments', [
        'learner_id' => $learner->id,
        'reference' => $learner->student_number.'/01',
    ]);
});

it('gives the second payment the next sequence number', function () {
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerWithMonthlyInvoices();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '200.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2027-01-10',
            'items' => schoolFeePaymentItems(),
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '200.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2027-01-11',
            'items' => schoolFeePaymentItems(),
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('payments', [
        'learner_id' => $learner->id,
        'reference' => $learner->student_number.'/02',
    ]);
});

it('does not reuse a reversed payment reference', function () {
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerWithMonthlyInvoices();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '500.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2027-01-10',
            'items' => schoolFeePaymentItems(),
        ])
        ->assertRedirect();

    $payment = Payment::query()->first();

    $this->actingAs($admin)
        ->post('/admin/payments/'.$payment->id.'/reverse')
        ->assertRedirect();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '500.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2027-01-11',
            'items' => schoolFeePaymentItems(),
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('payments', [
        'id' => $payment->id,
        'reference' => $learner->student_number.'/01',
        'status' => PaymentStatus::Reversed->value,
    ]);
    $this->assertDatabaseHas('payments', [
        'learner_id' => $learner->id,
        'reference' => $learner->student_number.'/02',
        'status' => PaymentStatus::Recorded->value,
    ]);
});

it('ignores a posted payment reference', function () {
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerWithMonthlyInvoices();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '500.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2027-01-10',
            'reference' => 'TYPED-REF',
            'items' => schoolFeePaymentItems(),
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('payments', [
        'learner_id' => $learner->id,
        'reference' => $learner->student_number.'/01',
    ]);
    $this->assertDatabaseMissing('payments', [
        'reference' => 'TYPED-REF',
    ]);
});

it('shows the next generated reference and no typed reference input', function () {
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerWithMonthlyInvoices();

    $this->actingAs($admin)
        ->get('/admin/payments/create?learner_id='.$learner->id)
        ->assertOk()
        ->assertSee($learner->student_number.'/01')
        ->assertDontSee('name="reference"', false);
});

it('shows overdue unpaid invoices as arrears', function () {
    $this->travelTo('2027-02-06');
    [$learner] = enrolledLearnerWithMonthlyInvoices();

    expect($learner->fresh()->arrearsAmount())->toBe('2750.00');
});

it('restores the balance when a payment is reversed', function () {
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerWithMonthlyInvoices();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '500.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2027-01-10',
            'items' => schoolFeePaymentItems(),
        ])
        ->assertRedirect();

    $payment = Payment::query()->first();

    $this->actingAs($admin)
        ->post('/admin/payments/'.$payment->id.'/reverse')
        ->assertRedirect(route('admin.payments.show', $payment));

    expect($payment->fresh()->status)->toBe(PaymentStatus::Reversed)
        ->and($learner->fresh()->balance())->toBe('7750.00');

    $january = Invoice::query()
        ->where('learner_id', $learner->id)
        ->tuition()
        ->where('description', 'January 2027 monthly fee')
        ->first();

    expect($january->fresh()->status)->toBe(InvoiceStatus::Unpaid);
});

it('filters the payments table by the selected method id', function () {
    $admin = User::factory()->create();
    $cash = Payment::factory()->create([
        'received_by_user_id' => $admin->id,
        'reference' => 'CASH-PAY-1',
    ]);
    Payment::factory()->eft()->create([
        'received_by_user_id' => $admin->id,
        'reference' => 'EFT-PAY-1',
    ]);

    $this->actingAs($admin)
        ->get('/admin/payments?method='.$cash->payment_method_id)
        ->assertOk()
        ->assertSee('CASH-PAY-1')
        ->assertDontSee('EFT-PAY-1');
});

it('filters the payments table by the selected learner', function () {
    $admin = User::factory()->create();
    $anna = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $ben = Learner::factory()->create([
        'first_names' => 'Ben',
        'surname' => 'Amutenya',
    ]);
    Payment::factory()->create([
        'learner_id' => $anna->id,
        'received_by_user_id' => $admin->id,
        'reference' => 'ANNA-PAY-1',
    ]);
    Payment::factory()->create([
        'learner_id' => $ben->id,
        'received_by_user_id' => $admin->id,
        'reference' => 'BEN-PAY-1',
    ]);

    $this->actingAs($admin)
        ->get('/admin/payments?learner_id='.$anna->id)
        ->assertOk()
        ->assertSee('ANNA-PAY-1')
        ->assertDontSee('BEN-PAY-1');
});

it('makes each payment table row open the payment page', function () {
    $admin = User::factory()->create();
    $payment = Payment::factory()->create([
        'reference' => 'CLICK-PAY-1',
        'received_by_user_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/payments')
        ->assertOk()
        ->assertSee('data-row-href="'.route('admin.payments.show', $payment).'"', false);
});

it('shows summary cards for the filtered payments list', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    Payment::factory()->create([
        'learner_id' => $learner->id,
        'amount' => '500.00',
        'reference' => 'ANNA-PAY-1',
        'received_by_user_id' => $admin->id,
    ]);
    Payment::factory()->create([
        'learner_id' => $learner->id,
        'amount' => '150.00',
        'reference' => 'ANNA-PAY-2',
        'received_by_user_id' => $admin->id,
    ]);
    Payment::factory()->create([
        'amount' => '300.00',
        'reference' => 'OTHER-PAY-1',
        'received_by_user_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/payments?learner_id='.$learner->id)
        ->assertOk()
        ->assertSee('Records')
        ->assertSee('Total Amount')
        ->assertSee('N$ 650.00')
        ->assertDontSee('N$ 950.00')
        ->assertDontSee('OTHER-PAY-1');
});

it('keeps the full payment totals on later pages', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create();

    foreach (range(1, 16) as $index) {
        Payment::factory()->create([
            'learner_id' => $learner->id,
            'amount' => '100.00',
            'reference' => 'PAY-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
            'paid_on' => '2027-01-10',
            'received_by_user_id' => $admin->id,
        ]);
    }

    $this->actingAs($admin)
        ->get('/admin/payments?learner_id='.$learner->id.'&page=2')
        ->assertOk()
        ->assertSee('PAY-01')
        ->assertSee('N$ 1600.00');
});

it('shows run report, download csv, and clear filters on the payments page', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/payments')
        ->assertOk()
        ->assertSee('Learner')
        ->assertSee('Method')
        ->assertSee('Status')
        ->assertSee('Run report')
        ->assertSee('Download CSV')
        ->assertSee('Clear filters')
        ->assertSee(route('admin.payments.index'), false)
        ->assertDontSee('>Filter</button>', false);
});

it('downloads the payments list as csv', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    Payment::factory()->create([
        'learner_id' => $learner->id,
        'amount' => '500.00',
        'reference' => 'ANNA-PAY-1',
        'received_by_user_id' => $admin->id,
    ]);

    $response = $this->actingAs($admin)
        ->get('/admin/payments?export=1');

    $response
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    expect($response->streamedContent())
        ->toContain('ANNA-PAY-1')
        ->toContain('500.00');
});

it('downloads only the selected learner payments as csv', function () {
    $admin = User::factory()->create();
    $anna = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $ben = Learner::factory()->create([
        'first_names' => 'Ben',
        'surname' => 'Amutenya',
    ]);
    Payment::factory()->create([
        'learner_id' => $anna->id,
        'received_by_user_id' => $admin->id,
        'reference' => 'ANNA-PAY-1',
    ]);
    Payment::factory()->create([
        'learner_id' => $ben->id,
        'received_by_user_id' => $admin->id,
        'reference' => 'BEN-PAY-1',
    ]);

    $response = $this->actingAs($admin)
        ->get('/admin/payments?learner_id='.$anna->id.'&export=1');

    $response
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    expect($response->streamedContent())
        ->toContain('ANNA-PAY-1')
        ->not->toContain('BEN-PAY-1');
});

it('blocks deleting an application when recorded payments exist', function () {
    $admin = User::factory()->create();
    [$learner, $guardian, $application] = enrolledLearnerWithMonthlyInvoices();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'guardian_id' => $guardian->id,
            'amount' => '500.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2027-01-10',
            'items' => schoolFeePaymentItems(),
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->from('/admin/applications/'.$application->id)
        ->delete('/admin/applications/'.$application->id)
        ->assertRedirect('/admin/applications/'.$application->id)
        ->assertSessionHasErrors(['application' => 'This application cannot be deleted while recorded payments exist.']);

    $this->assertModelExists($application);
});

it('pays a chosen extra item without touching tuition invoices', function () {
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerWithMonthlyInvoices();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '200.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2027-01-10',
            'items' => ['school_uniform'],
        ])
        ->assertRedirect();

    $uniform = Invoice::query()->where('learner_id', $learner->id)->where('code', 'school_uniform')->first();
    $january = Invoice::query()
        ->where('learner_id', $learner->id)
        ->tuition()
        ->where('description', 'January 2027 monthly fee')
        ->first();

    expect($uniform->fresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($january->fresh()->status)->toBe(InvoiceStatus::Unpaid);
});

it('pays several ticked items together and leaves unticked invoices unpaid', function () {
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerWithMonthlyInvoices();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '250.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2027-01-10',
            'items' => ['registration_fee', 'school_fees'],
        ])
        ->assertRedirect();

    $registration = Invoice::query()->where('learner_id', $learner->id)->where('code', 'registration_fee')->first();
    $january = Invoice::query()
        ->where('learner_id', $learner->id)
        ->tuition()
        ->where('description', 'January 2027 monthly fee')
        ->first();
    $february = Invoice::query()
        ->where('learner_id', $learner->id)
        ->tuition()
        ->where('description', 'February 2027 monthly fee')
        ->first();
    $uniform = Invoice::query()->where('learner_id', $learner->id)->where('code', 'school_uniform')->first();

    expect($registration->fresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($january->fresh()->status)->toBe(InvoiceStatus::Partial)
        ->and($february->fresh()->status)->toBe(InvoiceStatus::Unpaid)
        ->and($uniform->fresh()->status)->toBe(InvoiceStatus::Unpaid);
});

it('rejects a payment that is more than the ticked remaining due', function () {
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerWithMonthlyInvoices();

    $this->actingAs($admin)
        ->from('/admin/payments/create')
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '250.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2027-01-10',
            'items' => ['school_uniform'],
        ])
        ->assertRedirect('/admin/payments/create')
        ->assertSessionHasErrors(['amount' => 'The payment is more than the remaining due of the ticked items.']);

    $this->assertDatabaseMissing('payments', [
        'learner_id' => $learner->id,
        'amount' => '250.00',
    ]);
});

it('requires staff to tick at least one item', function () {
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerWithMonthlyInvoices();

    $this->actingAs($admin)
        ->from('/admin/payments/create')
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '500.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2027-01-10',
        ])
        ->assertRedirect('/admin/payments/create')
        ->assertSessionHasErrors(['items' => 'Choose at least one item to pay.']);
});

it('shows school fees and extra items after a learner is chosen', function () {
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerWithMonthlyInvoices();

    $this->actingAs($admin)
        ->get('/admin/payments/create?learner_id='.$learner->id)
        ->assertOk()
        ->assertSee('School fees')
        ->assertSee('Registration fee')
        ->assertSee('School uniform');
});

it('sorts the payments table by amount', function (string $direction, array $order) {
    $admin = User::factory()->create();
    Payment::factory()->create([
        'amount' => '200.00',
        'reference' => 'PAY-LOW',
        'received_by_user_id' => $admin->id,
    ]);
    Payment::factory()->create([
        'amount' => '800.00',
        'reference' => 'PAY-HIGH',
        'received_by_user_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/payments?sort=amount&direction='.$direction)
        ->assertOk()
        ->assertSeeInOrder($order);
})->with([
    'ascending' => ['asc', ['PAY-LOW', 'PAY-HIGH']],
    'descending' => ['desc', ['PAY-HIGH', 'PAY-LOW']],
]);

it('ignores an unknown payments table sort column', function () {
    $admin = User::factory()->create();
    Payment::factory()->create([
        'paid_on' => '2027-01-10',
        'reference' => 'PAY-OLD',
        'received_by_user_id' => $admin->id,
    ]);
    Payment::factory()->create([
        'paid_on' => '2027-02-10',
        'reference' => 'PAY-NEW',
        'received_by_user_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/payments?sort=notes&direction=asc')
        ->assertOk()
        ->assertSeeInOrder(['PAY-NEW', 'PAY-OLD']);
});
