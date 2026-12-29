<?php

use App\Models\Invoice;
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
        'paid_on' => '2027-01-10',
        'received_by_user_id' => $admin->id,
    ]);
    Payment::factory()->create([
        'learner_id' => $learner->id,
        'amount' => '150.00',
        'paid_on' => '2027-01-20',
        'received_by_user_id' => $admin->id,
    ]);
    Payment::factory()->eft()->create([
        'learner_id' => $learner->id,
        'amount' => '200.00',
        'reference' => 'EFT-9',
        'paid_on' => '2027-02-10',
        'received_by_user_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/finance-reports?report=collections&from=2027-01-01&to=2027-01-31')
        ->assertOk()
        ->assertSee('Anna Shilongo')
        ->assertSee('500.00')
        ->assertSee('150.00')
        ->assertSee('Records')
        ->assertSee('Total Amount')
        ->assertSee('data-row-href="'.route('admin.payments.show', Payment::query()->first()).'"', false)
        ->assertSee('N$ 650.00')
        ->assertDontSee('200.00');
});

it('filters the collections report by learner', function () {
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
        'amount' => '500.00',
        'paid_on' => '2027-01-10',
        'received_by_user_id' => $admin->id,
    ]);
    Payment::factory()->create([
        'learner_id' => $ben->id,
        'amount' => '300.00',
        'reference' => 'BEN-PAY',
        'paid_on' => '2027-01-11',
        'received_by_user_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/finance-reports?report=collections&learner_id='.$anna->id)
        ->assertOk()
        ->assertSee('All learners')
        ->assertSee('Anna Shilongo')
        ->assertSee('N$ 500.00')
        ->assertDontSee('BEN-PAY')
        ->assertDontSee('300.00')
        ->assertDontSee('N$ 800.00');
});

it('shows a clear filters link that keeps the current report', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/finance-reports?report=outstanding&from=2027-01-01')
        ->assertOk()
        ->assertSee('Clear filters')
        ->assertSee(route('admin.finance-reports.index', ['report' => 'outstanding']), false);
});

it('shows outstanding balance totals and not collection amount totals', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    Invoice::factory()->create([
        'learner_id' => $learner->id,
        'amount' => '500.00',
    ]);

    $this->actingAs($admin)
        ->get('/admin/finance-reports?report=outstanding')
        ->assertOk()
        ->assertSee('Anna Shilongo')
        ->assertSee('Total Balance')
        ->assertSee('N$ 500.00')
        ->assertDontSee('Total Amount');
});

it('paginates collections and keeps the full report total on each page', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);

    foreach (range(1, 16) as $index) {
        Payment::factory()->create([
            'learner_id' => $learner->id,
            'amount' => '100.00',
            'reference' => 'COL-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
            'paid_on' => '2027-01-10',
            'received_by_user_id' => $admin->id,
        ]);
    }

    $this->actingAs($admin)
        ->get('/admin/finance-reports?report=collections')
        ->assertOk()
        ->assertSee('COL-01')
        ->assertSee('COL-15')
        ->assertDontSee('COL-16')
        ->assertSee('N$ 1600.00');

    $this->actingAs($admin)
        ->get('/admin/finance-reports?report=collections&page=2')
        ->assertOk()
        ->assertSee('COL-16')
        ->assertDontSee('COL-01')
        ->assertSee('N$ 1600.00');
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
    Payment::factory()->create([
        'learner_id' => $learner->id,
        'amount' => '150.00',
        'received_by_user_id' => $admin->id,
    ]);

    $response = $this->actingAs($admin)
        ->get('/admin/finance-reports?report=collections&export=1');

    $response
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    expect($response->streamedContent())
        ->toContain('Total')
        ->toContain('650.00');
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

it('sorts the collections report by amount', function (string $direction, array $order) {
    $admin = User::factory()->create();
    Payment::factory()->create([
        'amount' => '150.00',
        'reference' => 'LOW-AMT',
        'paid_on' => '2027-01-10',
        'received_by_user_id' => $admin->id,
    ]);
    Payment::factory()->create([
        'amount' => '500.00',
        'reference' => 'HIGH-AMT',
        'paid_on' => '2027-01-11',
        'received_by_user_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/finance-reports?report=collections&sort=Amount&direction='.$direction)
        ->assertOk()
        ->assertSeeInOrder($order);
})->with([
    'ascending' => ['asc', ['LOW-AMT', 'HIGH-AMT']],
    'descending' => ['desc', ['HIGH-AMT', 'LOW-AMT']],
]);

it('ignores an unknown finance report sort column', function () {
    $admin = User::factory()->create();
    Payment::factory()->create([
        'amount' => '150.00',
        'reference' => 'FIRST-PAY',
        'paid_on' => '2027-01-10',
        'received_by_user_id' => $admin->id,
    ]);
    Payment::factory()->create([
        'amount' => '500.00',
        'reference' => 'SECOND-PAY',
        'paid_on' => '2027-01-20',
        'received_by_user_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/finance-reports?report=collections&sort=Notes&direction=desc')
        ->assertOk()
        ->assertSeeInOrder(['FIRST-PAY', 'SECOND-PAY']);
});
