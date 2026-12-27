<?php

use App\Models\Invoice;
use App\Models\Learner;
use App\Models\Payment;
use App\Models\ReceivedPaymentMethod;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

it('redirects guests away from the payment methods table', function () {
    $this->get('/admin/payment-methods')
        ->assertRedirect('/admin/login');
});

it('lists payment methods for a signed-in admin', function () {
    $admin = User::factory()->create();
    $paymentMethod = ReceivedPaymentMethod::factory()->cash()->create();

    $this->actingAs($admin)
        ->get('/admin/payment-methods')
        ->assertOk()
        ->assertSee($paymentMethod->name)
        ->assertDontSee('>Code</', false)
        ->assertSee('data-row-href="'.route('admin.payment-methods.show', $paymentMethod).'"', false);
});

it('creates a payment method from the admin form', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/payment-methods', [
            'name' => 'Mobile money',
            'requires_reference' => '1',
            'is_active' => '1',
            'sort_order' => 4,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('payment_methods', [
        'name' => 'Mobile money',
        'requires_reference' => true,
        'is_active' => true,
        'sort_order' => 4,
    ]);
});

it('renames a payment method and still shows the new name on existing payments', function () {
    $admin = User::factory()->create();
    $paymentMethod = ReceivedPaymentMethod::factory()->cash()->create();
    $payment = Payment::factory()->create([
        'payment_method_id' => $paymentMethod->id,
        'received_by_user_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->put('/admin/payment-methods/'.$paymentMethod->id, [
            'name' => 'Cash desk',
            'requires_reference' => '0',
            'is_active' => '1',
            'sort_order' => 1,
        ])
        ->assertRedirect(route('admin.payment-methods.show', $paymentMethod));

    $this->assertDatabaseHas('payment_methods', [
        'id' => $paymentMethod->id,
        'name' => 'Cash desk',
    ]);

    $this->actingAs($admin)
        ->get('/admin/payments/'.$payment->id)
        ->assertOk()
        ->assertSee('Cash desk');
});

it('disables a payment method so record payment no longer offers it', function () {
    $admin = User::factory()->create();
    $paymentMethod = ReceivedPaymentMethod::factory()->cash()->create();
    ReceivedPaymentMethod::factory()->eft()->create();

    $this->actingAs($admin)
        ->put('/admin/payment-methods/'.$paymentMethod->id, [
            'name' => 'Cash',
            'requires_reference' => '0',
            'is_active' => '0',
            'sort_order' => 1,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('payment_methods', [
        'id' => $paymentMethod->id,
        'is_active' => false,
    ]);

    $this->actingAs($admin)
        ->get('/admin/payments/create')
        ->assertOk()
        ->assertSee('EFT')
        ->assertDontSee('>Cash<', false);
});

it('records a payment with a newly added active method', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'student_number' => 'NF001',
    ]);
    Invoice::factory()->create([
        'learner_id' => $learner->id,
        'amount' => '500.00',
    ]);
    $paymentMethod = ReceivedPaymentMethod::factory()->create([
        'name' => 'Mobile money',
        'requires_reference' => false,
        'is_active' => true,
        'sort_order' => 4,
    ]);

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '250.00',
            'method' => $paymentMethod->id,
            'paid_on' => '2027-01-10',
            'items' => schoolFeePaymentItems(),
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('payments', [
        'learner_id' => $learner->id,
        'amount' => '250.00',
        'payment_method_id' => $paymentMethod->id,
    ]);
});

it('rejects a disabled payment method when recording a payment', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create();
    $paymentMethod = ReceivedPaymentMethod::factory()->cash()->inactive()->create();

    $this->actingAs($admin)
        ->from('/admin/payments/create')
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '250.00',
            'method' => $paymentMethod->id,
            'paid_on' => '2027-01-10',
            'items' => schoolFeePaymentItems(),
        ])
        ->assertRedirect('/admin/payments/create')
        ->assertSessionHasErrors(['method' => 'Choose an active payment method.']);
});

it('blocks deleting a payment method that existing payments still use', function () {
    $admin = User::factory()->create();
    $paymentMethod = ReceivedPaymentMethod::factory()->cash()->create();
    Payment::factory()->create([
        'payment_method_id' => $paymentMethod->id,
        'received_by_user_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->from('/admin/payment-methods/'.$paymentMethod->id)
        ->delete('/admin/payment-methods/'.$paymentMethod->id)
        ->assertRedirect('/admin/payment-methods/'.$paymentMethod->id)
        ->assertSessionHasErrors([
            'payment_method' => 'This payment method cannot be deleted while payments still use it. Disable it instead.',
        ]);

    $this->assertModelExists($paymentMethod);
});

it('shows a new payment method on school overview', function () {
    $this->travelTo('2027-01-20');
    $admin = User::factory()->create();
    ReceivedPaymentMethod::factory()->create([
        'name' => 'Mobile money',
        'sort_order' => 4,
    ]);

    $this->actingAs($admin)
        ->get('/admin/outstanding?month=2027-01')
        ->assertOk()
        ->assertSee('Mobile money this month (January 2027)');
});

it('stores payment methods without a code column', function () {
    expect(Schema::hasColumn('payment_methods', 'code'))->toBeFalse()
        ->and(Schema::hasColumn('payments', 'method'))->toBeFalse()
        ->and(Schema::hasColumn('payments', 'payment_method_id'))->toBeTrue();
});
