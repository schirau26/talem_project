<?php

use App\Enums\Gender;
use App\Enums\PaymentMethod;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Invoice;
use App\Models\SchoolClass;
use App\Models\SchoolListFee;
use App\Models\User;

it('redirects guests away from the school list fees pages', function () {
    $fee = SchoolListFee::query()->where('code', 'registration_fee')->first();

    $this->get('/admin/school-list-fees')
        ->assertRedirect('/admin/login');
    $this->get('/admin/school-list-fees/'.$fee->id.'/edit')
        ->assertRedirect('/admin/login');
});

it('lists the six school list fees for a signed-in admin', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/school-list-fees')
        ->assertOk()
        ->assertSee('Registration fee')
        ->assertSee('School development fund')
        ->assertSee('Stationery')
        ->assertSee('Ink contribution')
        ->assertSee('School uniform')
        ->assertSee('School tracksuit')
        ->assertSee('N$ 100.00');
});

it('saves an edited school list fee price', function () {
    $admin = User::factory()->create();
    $fee = SchoolListFee::query()->where('code', 'stationery')->first();

    $this->actingAs($admin)
        ->put('/admin/school-list-fees/'.$fee->id, [
            'name' => 'Stationery',
            'amount' => '550.00',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.school-list-fees.index'));

    $this->assertDatabaseHas('school_list_fees', [
        'id' => $fee->id,
        'amount' => '550.00',
    ]);
});

it('uses the new price on the next invoice and leaves an issued invoice unchanged', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $schoolClass = SchoolClass::factory()->create();
    $fee = SchoolListFee::query()->where('code', 'stationery')->first();

    $this->actingAs($admin)
        ->post('/admin/applications', [
            'learner' => [
                'first_names' => 'Anna',
                'surname' => 'Shilongo',
                'date_of_birth' => '2020-03-15',
                'gender' => Gender::Female->value,
            ],
            'primary_guardian' => [
                'first_names' => 'Maria',
                'surname' => 'Shilongo',
            ],
            'academic_year_id' => $academicYear->id,
            'school_class_id' => $schoolClass->id,
            'financial_agreement' => [
                'payment_method' => PaymentMethod::Monthly->value,
                'amount_per_month' => '500.00',
                'payment_starts_on' => '2027-01-05',
            ],
        ])
        ->assertRedirect();

    $firstApplication = Application::query()->first();

    $this->actingAs($admin)
        ->put('/admin/school-list-fees/'.$fee->id, [
            'name' => 'Stationery',
            'amount' => '550.00',
            'is_active' => '1',
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post('/admin/applications', [
            'learner' => [
                'first_names' => 'Ben',
                'surname' => 'Amutenya',
                'date_of_birth' => '2020-04-15',
                'gender' => Gender::Male->value,
            ],
            'primary_guardian' => [
                'first_names' => 'Petrus',
                'surname' => 'Amutenya',
            ],
            'academic_year_id' => $academicYear->id,
            'school_class_id' => $schoolClass->id,
            'financial_agreement' => [
                'payment_method' => PaymentMethod::Monthly->value,
                'amount_per_month' => '500.00',
                'payment_starts_on' => '2027-01-05',
            ],
        ])
        ->assertRedirect();

    $secondApplication = Application::query()->where('id', '!=', $firstApplication->id)->first();

    $this->assertDatabaseHas('invoices', [
        'application_id' => $firstApplication->id,
        'code' => 'stationery',
        'amount' => '500.00',
    ]);
    $this->assertDatabaseHas('invoices', [
        'application_id' => $secondApplication->id,
        'code' => 'stationery',
        'amount' => '550.00',
    ]);
    expect(Invoice::query()->where('application_id', $firstApplication->id)->where('code', 'stationery')->value('amount'))->toBe('500.00');
});
