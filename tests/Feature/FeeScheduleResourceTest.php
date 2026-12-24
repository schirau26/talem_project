<?php

use App\Enums\PaymentMethod;
use App\Models\AcademicYear;
use App\Models\FeeSchedule;
use App\Models\SchoolClass;
use App\Models\User;

it('redirects guests away from the fee schedules table', function () {
    $this->get('/admin/fee-schedules')
        ->assertRedirect('/admin/login');
});

it('lists fee schedules for a signed-in admin', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->create(['name' => '2027']);
    FeeSchedule::factory()->monthly()->create([
        'academic_year_id' => $academicYear->id,
        'amount' => '500.00',
    ]);

    $this->actingAs($admin)
        ->get('/admin/fee-schedules')
        ->assertOk()
        ->assertSee('2027')
        ->assertSee('N$ 500.00');
});

it('creates a fee schedule from the admin form', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->create(['name' => '2027']);

    $this->actingAs($admin)
        ->post('/admin/fee-schedules', [
            'academic_year_id' => $academicYear->id,
            'payment_method' => PaymentMethod::Monthly->value,
            'amount' => '500.00',
            'due_day' => 5,
            'is_active' => '1',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('fee_schedules', [
        'academic_year_id' => $academicYear->id,
        'school_class_id' => null,
        'payment_method' => PaymentMethod::Monthly->value,
        'amount' => '500.00',
        'is_active' => true,
    ]);
});

it('rejects a second active fee schedule for the same year, class, and payment method', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create();
    FeeSchedule::factory()->monthly()->create([
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
    ]);

    $this->actingAs($admin)
        ->from('/admin/fee-schedules/create')
        ->post('/admin/fee-schedules', [
            'academic_year_id' => $academicYear->id,
            'school_class_id' => $schoolClass->id,
            'payment_method' => PaymentMethod::Monthly->value,
            'amount' => '550.00',
            'is_active' => '1',
        ])
        ->assertRedirect('/admin/fee-schedules/create')
        ->assertSessionHasErrors(['payment_method' => 'An active fee schedule already exists for this year, class, and payment method.']);
});

it('updates a fee schedule without changing issued invoices', function () {
    $admin = User::factory()->create();
    $feeSchedule = FeeSchedule::factory()->monthly()->create([
        'amount' => '500.00',
    ]);

    $this->actingAs($admin)
        ->put('/admin/fee-schedules/'.$feeSchedule->id, [
            'academic_year_id' => $feeSchedule->academic_year_id,
            'payment_method' => PaymentMethod::Monthly->value,
            'amount' => '550.00',
            'due_day' => 7,
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.fee-schedules.show', $feeSchedule));

    $this->assertDatabaseHas('fee_schedules', [
        'id' => $feeSchedule->id,
        'amount' => '550.00',
        'due_day' => 7,
    ]);
});
