<?php

use App\Actions\GenerateLearnerInvoices;
use App\Enums\PaymentMethod;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\FinancialAgreement;
use App\Models\Guardian;
use App\Models\Learner;
use App\Models\SchoolClass;
use App\Models\User;

it('links from the learner page to invoices and payments for that learner', function () {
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
        'school_class_id' => SchoolClass::factory()->create()->id,
    ]);
    FinancialAgreement::factory()->create([
        'application_id' => $application->id,
        'payment_method' => PaymentMethod::Monthly,
        'amount_per_month' => '500.00',
        'payment_starts_on' => '2027-01-05',
    ]);
    app(GenerateLearnerInvoices::class)->handle($application->refresh());

    $this->actingAs($admin)
        ->get('/admin/learners/'.$learner->id)
        ->assertOk()
        ->assertSee('Invoice')
        ->assertSee('Arrears')
        ->assertSee('Payment')
        ->assertSee(route('admin.invoices.index', ['learner_id' => $learner->id]), false)
        ->assertSee(e(route('admin.invoices.index', ['learner_id' => $learner->id, 'overdue' => 1])), false)
        ->assertSee(route('admin.payments.index', ['learner_id' => $learner->id]), false)
        ->assertSee('Record payment')
        ->assertDontSee('January 2027 monthly fee')
        ->assertDontSee('No invoices yet.')
        ->assertDontSee('No payments recorded yet.');
});

it('shows family balance and linked children on the guardian page', function () {
    seedReceivedPaymentMethods();
    $admin = User::factory()->create();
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
    $application = Application::factory()->enrolled()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => SchoolClass::factory()->nursery()->create()->id,
    ]);
    FinancialAgreement::factory()->create([
        'application_id' => $application->id,
        'payment_method' => PaymentMethod::Monthly,
        'amount_per_month' => '500.00',
        'payment_starts_on' => '2027-01-05',
    ]);
    app(GenerateLearnerInvoices::class)->handle($application->refresh());
    $learner->forceFill(['student_number' => 'NF001'])->save();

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
        ->get('/admin/guardians/'.$guardian->id)
        ->assertOk()
        ->assertSee('Family balance')
        ->assertSee('Anna Shilongo')
        ->assertSee('N$ 7250.00')
        ->assertDontSee('Payments recorded for this guardian')
        ->assertDontSee('January 2027 monthly fee');
});
