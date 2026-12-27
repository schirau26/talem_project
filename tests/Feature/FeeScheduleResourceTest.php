<?php

use App\Models\AcademicYear;
use App\Models\FeeSchedule;
use App\Models\Invoice;
use App\Models\User;

it('redirects guests away from the fee schedules table', function () {
    $this->get('/admin/fee-schedules')
        ->assertRedirect('/admin/login');
});

it('lists fee schedules for a signed-in admin', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->create(['name' => '2027']);
    FeeSchedule::factory()->create([
        'academic_year_id' => $academicYear->id,
        'due_day' => 5,
    ]);

    $this->actingAs($admin)
        ->get('/admin/fee-schedules')
        ->assertOk()
        ->assertSee('2027')
        ->assertSee('5')
        ->assertSee('data-row-href="'.route('admin.fee-schedules.show', FeeSchedule::query()->first()).'"', false);
});

it('creates a fee schedule from the admin form', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->create(['name' => '2027']);

    $this->actingAs($admin)
        ->post('/admin/fee-schedules', [
            'academic_year_id' => $academicYear->id,
            'due_day' => 5,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('fee_schedules', [
        'academic_year_id' => $academicYear->id,
        'due_day' => 5,
    ]);
});

it('rejects a second fee schedule for the same academic year', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->create(['name' => '2027']);
    FeeSchedule::factory()->create([
        'academic_year_id' => $academicYear->id,
    ]);

    $this->actingAs($admin)
        ->from('/admin/fee-schedules/create')
        ->post('/admin/fee-schedules', [
            'academic_year_id' => $academicYear->id,
            'due_day' => 7,
        ])
        ->assertRedirect('/admin/fee-schedules/create')
        ->assertSessionHasErrors(['academic_year_id' => 'A fee schedule already exists for this academic year.']);
});

it('updates a fee schedule without changing issued invoices', function () {
    $admin = User::factory()->create();
    $feeSchedule = FeeSchedule::factory()->create([
        'due_day' => 5,
    ]);
    $invoice = Invoice::factory()->create([
        'academic_year_id' => $feeSchedule->academic_year_id,
        'due_on' => '2027-01-05',
    ]);

    $this->actingAs($admin)
        ->put('/admin/fee-schedules/'.$feeSchedule->id, [
            'academic_year_id' => $feeSchedule->academic_year_id,
            'due_day' => 7,
        ])
        ->assertRedirect(route('admin.fee-schedules.show', $feeSchedule));

    $this->assertDatabaseHas('fee_schedules', [
        'id' => $feeSchedule->id,
        'due_day' => 7,
    ]);
    expect($invoice->fresh()->due_on->toDateString())->toBe('2027-01-05');
});

it('sorts the fee schedules table by due day', function (string $direction, array $order) {
    $admin = User::factory()->create();
    FeeSchedule::factory()->create([
        'academic_year_id' => AcademicYear::factory()->create(['name' => '2026'])->id,
        'due_day' => 12,
    ]);
    FeeSchedule::factory()->create([
        'academic_year_id' => AcademicYear::factory()->create(['name' => '2027'])->id,
        'due_day' => 5,
    ]);

    $this->actingAs($admin)
        ->get('/admin/fee-schedules?sort=due_day&direction='.$direction)
        ->assertOk()
        ->assertSeeInOrder($order);
})->with([
    'ascending' => ['asc', ['5', '12']],
    'descending' => ['desc', ['12', '5']],
]);

it('ignores an unknown fee schedules table sort column', function () {
    $admin = User::factory()->create();
    FeeSchedule::factory()->create([
        'academic_year_id' => AcademicYear::factory()->create(['name' => '2026'])->id,
        'due_day' => 5,
    ]);
    FeeSchedule::factory()->create([
        'academic_year_id' => AcademicYear::factory()->create(['name' => '2027'])->id,
        'due_day' => 7,
    ]);

    $this->actingAs($admin)
        ->get('/admin/fee-schedules?sort=id&direction=asc')
        ->assertOk()
        ->assertSeeInOrder(['2027', '2026']);
});
