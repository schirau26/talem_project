<?php

use App\Enums\ReceivedPaymentMethod;
use App\Models\Learner;
use App\Models\Payment;
use App\Models\User;

it('redirects guests away from finance reports', function () {
    $this->get('/admin/finance-reports')
        ->assertRedirect('/admin/login');
});

it('shows collected payments in the collections report', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    Payment::factory()->create([
        'learner_id' => $learner->id,
        'amount' => '500.00',
        'method' => ReceivedPaymentMethod::Cash,
        'paid_on' => '2027-01-10',
        'received_by_user_id' => $admin->id,
    ]);
    Payment::factory()->create([
        'learner_id' => $learner->id,
        'amount' => '200.00',
        'method' => ReceivedPaymentMethod::Eft,
        'reference' => 'EFT-9',
        'paid_on' => '2027-02-10',
        'received_by_user_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/finance-reports?report=collections&from=2027-01-01&to=2027-01-31')
        ->assertOk()
        ->assertSee('Anna Shilongo')
        ->assertSee('500.00')
        ->assertDontSee('200.00');
});

it('downloads the collections report as csv', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    Payment::factory()->create([
        'learner_id' => $learner->id,
        'amount' => '500.00',
        'received_by_user_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/finance-reports?report=collections&export=1')
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');
});

it('shows collected this month and arrears on the dashboard', function () {
    $this->travelTo('2027-01-20');
    $admin = User::factory()->create();
    Payment::factory()->create([
        'amount' => '500.00',
        'paid_on' => '2027-01-10',
        'received_by_user_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Collected this month')
        ->assertSee('N$ 500.00')
        ->assertSee('Total arrears');
});
