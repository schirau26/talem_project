<?php

use App\Actions\GenerateLearnerInvoices;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReceivedPaymentMethod;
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
    $schoolClass = SchoolClass::factory()->create();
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

    return [$learner, $guardian, $application];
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
            'method' => ReceivedPaymentMethod::Cash->value,
            'paid_on' => '2027-01-10',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('payments', [
        'learner_id' => $learner->id,
        'amount' => '500.00',
        'method' => ReceivedPaymentMethod::Cash->value,
        'status' => PaymentStatus::Recorded->value,
    ]);

    $january = Invoice::query()->where('learner_id', $learner->id)->orderBy('period_start')->first();

    expect($january->fresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($learner->fresh()->balance())->toBe('5500.00');
});

it('marks an invoice partial when the payment is smaller than the amount due', function () {
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerWithMonthlyInvoices();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '200.00',
            'method' => ReceivedPaymentMethod::Cash->value,
            'paid_on' => '2027-01-10',
        ])
        ->assertRedirect();

    $january = Invoice::query()->where('learner_id', $learner->id)->orderBy('period_start')->first();

    expect($january->fresh()->status)->toBe(InvoiceStatus::Partial);
});

it('requires a reference for eft and card payments', function () {
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerWithMonthlyInvoices();

    $this->actingAs($admin)
        ->from('/admin/payments/create')
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '500.00',
            'method' => ReceivedPaymentMethod::Eft->value,
            'paid_on' => '2027-01-10',
        ])
        ->assertRedirect('/admin/payments/create')
        ->assertSessionHasErrors(['reference' => 'Enter the EFT or card reference.']);
});

it('shows overdue unpaid invoices as arrears', function () {
    $this->travelTo('2027-02-06');
    [$learner] = enrolledLearnerWithMonthlyInvoices();

    expect($learner->fresh()->arrearsAmount())->toBe('1000.00');
});

it('restores the balance when a payment is reversed', function () {
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerWithMonthlyInvoices();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '500.00',
            'method' => ReceivedPaymentMethod::Cash->value,
            'paid_on' => '2027-01-10',
        ])
        ->assertRedirect();

    $payment = Payment::query()->first();

    $this->actingAs($admin)
        ->post('/admin/payments/'.$payment->id.'/reverse')
        ->assertRedirect(route('admin.payments.show', $payment));

    expect($payment->fresh()->status)->toBe(PaymentStatus::Reversed)
        ->and($learner->fresh()->balance())->toBe('6000.00');

    $january = Invoice::query()->where('learner_id', $learner->id)->orderBy('period_start')->first();

    expect($january->fresh()->status)->toBe(InvoiceStatus::Unpaid);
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

it('blocks deleting an application when recorded payments exist', function () {
    $admin = User::factory()->create();
    [$learner, $guardian, $application] = enrolledLearnerWithMonthlyInvoices();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'guardian_id' => $guardian->id,
            'amount' => '500.00',
            'method' => ReceivedPaymentMethod::Cash->value,
            'paid_on' => '2027-01-10',
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->from('/admin/applications/'.$application->id)
        ->delete('/admin/applications/'.$application->id)
        ->assertRedirect('/admin/applications/'.$application->id)
        ->assertSessionHasErrors(['application' => 'This application cannot be deleted while recorded payments exist.']);

    $this->assertModelExists($application);
});
