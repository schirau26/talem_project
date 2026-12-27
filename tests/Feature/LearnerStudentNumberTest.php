<?php

use App\Enums\Gender;
use App\Enums\PaymentMethod;
use App\Models\AcademicYear;
use App\Models\Learner;
use App\Models\SchoolClass;
use App\Models\User;

/**
 * @return array<string, mixed>
 */
function studentNumberApplicationPayload(
    AcademicYear $academicYear,
    SchoolClass $schoolClass,
    Learner $learner,
    bool $isReregistration = false,
): array {
    return [
        'learner' => [
            'id' => $isReregistration ? $learner->id : $learner->id,
            'first_names' => $learner->first_names,
            'surname' => $learner->surname,
            'date_of_birth' => $learner->date_of_birth->toDateString(),
            'gender' => $learner->gender->value,
        ],
        'primary_guardian' => [
            'first_names' => 'Maria',
            'surname' => 'Shilongo',
        ],
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
        'is_reregistration' => $isReregistration ? '1' : '0',
        'financial_agreement' => [
            'payment_method' => PaymentMethod::Monthly->value,
            'amount_per_month' => '500.00',
        ],
    ];
}

it('gives a new nursery male learner a student number', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->nursery()->create();

    $this->actingAs($admin)
        ->post('/admin/applications', [
            'learner' => [
                'first_names' => 'Ben',
                'surname' => 'Amutenya',
                'date_of_birth' => '2023-01-08',
                'gender' => Gender::Male->value,
            ],
            'primary_guardian' => [
                'first_names' => 'Maria',
                'surname' => 'Amutenya',
            ],
            'academic_year_id' => $academicYear->id,
            'school_class_id' => $schoolClass->id,
            'financial_agreement' => [
                'payment_method' => PaymentMethod::Monthly->value,
                'amount_per_month' => '500.00',
            ],
        ])
        ->assertRedirect();

    $learner = Learner::query()->where('surname', 'Amutenya')->first();

    expect($learner->student_number)->toBe('NM'.str_pad((string) $learner->id, 3, '0', STR_PAD_LEFT));
});

it('gives a new ecd learner a student number', function (string $className) {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create([
        'name' => $className,
        'sort_order' => 2,
    ]);

    $this->actingAs($admin)
        ->post('/admin/applications', [
            'learner' => [
                'first_names' => 'Ben',
                'surname' => 'Amutenya',
                'date_of_birth' => '2023-01-08',
                'gender' => Gender::Male->value,
            ],
            'primary_guardian' => [
                'first_names' => 'Maria',
                'surname' => 'Amutenya',
            ],
            'academic_year_id' => $academicYear->id,
            'school_class_id' => $schoolClass->id,
            'financial_agreement' => [
                'payment_method' => PaymentMethod::Monthly->value,
                'amount_per_month' => '500.00',
            ],
        ])
        ->assertRedirect();

    $learner = Learner::query()->where('surname', 'Amutenya')->first();

    expect($learner->student_number)->toBe('EM'.str_pad((string) $learner->id, 3, '0', STR_PAD_LEFT));
})->with([
    'ecd 1' => 'Early Childhood Development (ECD) 1',
    'ecd 2' => 'Early Childhood Development (ECD) 2',
]);

it('updates the class letter when a child re-registers into ecd', function () {
    $admin = User::factory()->create();
    $firstYear = AcademicYear::factory()->create([
        'name' => '2026',
        'starts_on' => '2026-01-01',
        'ends_on' => '2026-12-31',
    ]);
    $nextYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $nursery = SchoolClass::factory()->nursery()->create();
    $ecd = SchoolClass::factory()->create([
        'name' => 'Early Childhood Development (ECD)',
        'sort_order' => 2,
    ]);
    $learner = Learner::factory()->create([
        'first_names' => 'Ben',
        'surname' => 'Amutenya',
        'date_of_birth' => '2023-01-08',
        'gender' => Gender::Male,
    ]);

    $this->actingAs($admin)
        ->post('/admin/applications', studentNumberApplicationPayload($firstYear, $nursery, $learner))
        ->assertRedirect();

    expect($learner->fresh()->student_number)->toBe('NM'.str_pad((string) $learner->id, 3, '0', STR_PAD_LEFT));

    $this->actingAs($admin)
        ->post('/admin/applications', studentNumberApplicationPayload($nextYear, $ecd, $learner->fresh(), true))
        ->assertRedirect();

    expect($learner->fresh()->student_number)->toBe('EM'.str_pad((string) $learner->id, 3, '0', STR_PAD_LEFT));
});

it('grows the student number past three digits when the learner id is 1000', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->nursery()->create();
    $learner = Learner::factory()->make([
        'first_names' => 'Ben',
        'surname' => 'Amutenya',
        'date_of_birth' => '2023-01-08',
        'gender' => Gender::Male,
    ]);
    $learner->id = 1000;
    $learner->save();

    $this->actingAs($admin)
        ->post('/admin/applications', studentNumberApplicationPayload($academicYear, $schoolClass, $learner))
        ->assertRedirect();

    expect($learner->fresh()->student_number)->toBe('NM1000');
});

it('finds a learner by student number on the learners list', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->nursery()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Ben',
        'surname' => 'Amutenya',
        'date_of_birth' => '2023-01-08',
        'gender' => Gender::Male,
    ]);
    $other = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
        'gender' => Gender::Female,
    ]);

    $this->actingAs($admin)
        ->post('/admin/applications', studentNumberApplicationPayload($academicYear, $schoolClass, $learner))
        ->assertRedirect();

    $studentNumber = $learner->fresh()->student_number;

    $this->actingAs($admin)
        ->get('/admin/learners?student_number='.$studentNumber)
        ->assertOk()
        ->assertSee('Ben')
        ->assertSee($studentNumber)
        ->assertDontSee('>Anna</a>', false);

    expect($other->fresh()->student_number)->toBeNull();
});

it('shows the student number field on learner filter blocks', function (string $url) {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get($url)
        ->assertOk()
        ->assertSee('Filter by student number')
        ->assertSee('Student number');
})->with([
    'applications' => '/admin/applications',
    'learners' => '/admin/learners',
    'invoices' => '/admin/invoices',
    'payments' => '/admin/payments',
    'outstanding' => '/admin/outstanding',
    'finance reports' => '/admin/finance-reports',
    'archived applications' => '/admin/archives/applications',
    'archived invoices' => '/admin/archives/invoices',
    'archived payments' => '/admin/archives/payments',
    'archived documents' => '/admin/archives/documents',
    'archived school lists' => '/admin/archives/school-lists',
]);
