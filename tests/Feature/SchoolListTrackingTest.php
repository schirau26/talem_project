<?php

use App\Enums\Gender;
use App\Enums\LearnerEnrolmentItemStatus;
use App\Enums\PaymentMethod;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\EnrolmentItem;
use App\Models\FinancialAgreement;
use App\Models\Guardian;
use App\Models\Learner;
use App\Models\LearnerEnrolmentItem;
use App\Models\SchoolClass;
use App\Models\User;
use Database\Seeders\EnrolmentItemSeeder;

/**
 * @return array<string, mixed>
 */
function schoolListApplicationPayload(AcademicYear $academicYear, SchoolClass $schoolClass, Learner $learner, bool $isReregistration = false): array
{
    return [
        'learner' => [
            'id' => $isReregistration ? $learner->id : null,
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
            'payment_starts_on' => $academicYear->starts_on?->toDateString(),
        ],
    ];
}

it('redirects guests away from the school list', function () {
    $this->get('/admin/school-lists')
        ->assertRedirect('/admin/login');
});

it('creates an outstanding school list when a girl is newly registered', function () {
    $this->seed(EnrolmentItemSeeder::class);
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2026',
        'starts_on' => '2026-01-01',
        'ends_on' => '2026-12-31',
    ]);
    $schoolClass = SchoolClass::factory()->create(['name' => 'Nursery']);
    $learner = Learner::factory()->make([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
        'date_of_birth' => '2022-03-12',
        'gender' => Gender::Female,
    ]);

    $this->actingAs($admin)
        ->post('/admin/applications', schoolListApplicationPayload($academicYear, $schoolClass, $learner))
        ->assertRedirect();

    $application = Application::query()->first();

    expect($application->learnerEnrolmentItems()->count())->toBe(3);
    expect($application->learnerEnrolmentItems()->where('status', LearnerEnrolmentItemStatus::Outstanding)->count())->toBe(3);
    $this->assertDatabaseHas('learner_enrolment_items', [
        'application_id' => $application->id,
        'enrolment_item_id' => EnrolmentItem::query()->where('code', 'toiletries_term_1')->value('id'),
        'status' => LearnerEnrolmentItemStatus::Outstanding->value,
    ]);
    $this->assertDatabaseMissing('enrolment_items', [
        'code' => 'registration_fee',
        'is_active' => true,
    ]);
});

it('starts a re-registration year as outstanding without copying last year', function () {
    $this->seed(EnrolmentItemSeeder::class);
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
    $schoolClass = SchoolClass::factory()->create(['name' => 'Nursery']);
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
        'date_of_birth' => '2022-03-12',
        'gender' => Gender::Female,
    ]);

    $this->actingAs($admin)
        ->post('/admin/applications', schoolListApplicationPayload($firstYear, $schoolClass, $learner))
        ->assertRedirect();

    $firstApplication = Application::query()->where('academic_year_id', $firstYear->id)->first();
    $toiletriesItem = $firstApplication->learnerEnrolmentItems()
        ->where('enrolment_item_id', EnrolmentItem::query()->where('code', 'toiletries_term_1')->value('id'))
        ->first();

    $this->actingAs($admin)
        ->patch('/admin/learner-enrolment-items/'.$toiletriesItem->id, [
            'status' => LearnerEnrolmentItemStatus::Received->value,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post('/admin/applications', schoolListApplicationPayload($nextYear, $schoolClass, $learner->fresh(), true))
        ->assertRedirect();

    $nextApplication = Application::query()->where('academic_year_id', $nextYear->id)->first();

    expect($nextApplication->learnerEnrolmentItems()->where('status', LearnerEnrolmentItemStatus::Outstanding)->count())->toBe(3);
    $this->assertDatabaseHas('learner_enrolment_items', [
        'application_id' => $nextApplication->id,
        'enrolment_item_id' => EnrolmentItem::query()->where('code', 'toiletries_term_1')->value('id'),
        'status' => LearnerEnrolmentItemStatus::Outstanding->value,
    ]);
    $this->assertDatabaseHas('learner_enrolment_items', [
        'id' => $toiletriesItem->id,
        'status' => LearnerEnrolmentItemStatus::Received->value,
    ]);
});

it('does not reset the school list when an existing application is saved again', function () {
    $this->seed(EnrolmentItemSeeder::class);
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2026',
        'starts_on' => '2026-01-01',
        'ends_on' => '2026-12-31',
    ]);
    $schoolClass = SchoolClass::factory()->create(['name' => 'Nursery']);
    $learner = Learner::factory()->make([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
        'date_of_birth' => '2022-03-12',
        'gender' => Gender::Female,
    ]);

    $this->actingAs($admin)
        ->post('/admin/applications', schoolListApplicationPayload($academicYear, $schoolClass, $learner))
        ->assertRedirect();

    $application = Application::query()->first();
    $application->load('learner');
    $guardian = Guardian::factory()->create();
    $application->learner->guardians()->attach($guardian->id, [
        'relationship' => 'Mother',
        'is_primary' => true,
    ]);
    $toiletriesItem = $application->learnerEnrolmentItems()
        ->where('enrolment_item_id', EnrolmentItem::query()->where('code', 'toiletries_term_1')->value('id'))
        ->first();

    $this->actingAs($admin)
        ->patch('/admin/learner-enrolment-items/'.$toiletriesItem->id, [
            'status' => LearnerEnrolmentItemStatus::Received->value,
            'notes' => 'Brought to school',
        ])
        ->assertRedirect();

    $payload = schoolListApplicationPayload($academicYear, $schoolClass, $application->learner);
    $payload['primary_guardian']['id'] = $guardian->id;

    $this->actingAs($admin)
        ->put('/admin/applications/'.$application->id, $payload)
        ->assertRedirect();

    expect(LearnerEnrolmentItem::query()->where('application_id', $application->id)->count())->toBe(3);
    $this->assertDatabaseHas('learner_enrolment_items', [
        'id' => $toiletriesItem->id,
        'status' => LearnerEnrolmentItemStatus::Received->value,
        'notes' => 'Brought to school',
    ]);
});

it('keeps paid marks when an already enrolled application is saved again', function () {
    $this->seed(EnrolmentItemSeeder::class);
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2026',
        'starts_on' => '2026-01-01',
        'ends_on' => '2026-12-31',
    ]);
    $schoolClass = SchoolClass::factory()->create(['name' => 'Nursery']);
    $learner = Learner::factory()->make([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
        'date_of_birth' => '2022-03-12',
        'gender' => Gender::Female,
    ]);

    $this->actingAs($admin)
        ->post('/admin/applications', schoolListApplicationPayload($academicYear, $schoolClass, $learner))
        ->assertRedirect();

    $application = Application::query()->with('learner')->first();
    $guardian = Guardian::factory()->create();
    $application->learner->guardians()->attach($guardian->id, [
        'relationship' => 'Mother',
        'is_primary' => true,
    ]);
    $toiletriesItem = $application->learnerEnrolmentItems()
        ->where('enrolment_item_id', EnrolmentItem::query()->where('code', 'toiletries_term_1')->value('id'))
        ->first();

    $this->actingAs($admin)
        ->patch('/admin/learner-enrolment-items/'.$toiletriesItem->id, [
            'status' => LearnerEnrolmentItemStatus::Received->value,
        ])
        ->assertRedirect();

    $payload = schoolListApplicationPayload($academicYear, $schoolClass, $application->learner);
    $payload['primary_guardian']['id'] = $guardian->id;
    $payload['health_condition'] = 'Good';

    $this->actingAs($admin)
        ->put('/admin/applications/'.$application->id, $payload)
        ->assertRedirect();

    $this->assertDatabaseHas('learner_enrolment_items', [
        'id' => $toiletriesItem->id,
        'status' => LearnerEnrolmentItemStatus::Received->value,
    ]);
});

it('rejects marking a paid item as received', function () {
    $admin = User::factory()->create();
    $item = LearnerEnrolmentItem::factory()->create([
        'enrolment_item_id' => EnrolmentItem::factory()->paid()->create(['code' => 'registration_fee'])->id,
        'status' => LearnerEnrolmentItemStatus::Outstanding,
    ]);

    $this->actingAs($admin)
        ->from('/admin/school-lists/'.$item->application_id)
        ->patch('/admin/learner-enrolment-items/'.$item->id, [
            'status' => LearnerEnrolmentItemStatus::Received->value,
        ])
        ->assertRedirect('/admin/school-lists/'.$item->application_id)
        ->assertSessionHasErrors(['status' => 'This item is marked as paid, not received.']);

    $this->assertDatabaseHas('learner_enrolment_items', [
        'id' => $item->id,
        'status' => LearnerEnrolmentItemStatus::Outstanding->value,
    ]);
});

it('marks a received item and records the staff member', function () {
    $admin = User::factory()->create(['name' => 'Test User']);
    $item = LearnerEnrolmentItem::factory()->create([
        'enrolment_item_id' => EnrolmentItem::factory()->received()->create(['code' => 'toiletries_term_1'])->id,
        'status' => LearnerEnrolmentItemStatus::Outstanding,
        'amount' => null,
    ]);

    $this->actingAs($admin)
        ->patch('/admin/learner-enrolment-items/'.$item->id, [
            'status' => LearnerEnrolmentItemStatus::Received->value,
            'notes' => 'Brought to school',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('learner_enrolment_items', [
        'id' => $item->id,
        'status' => LearnerEnrolmentItemStatus::Received->value,
        'recorded_by_user_id' => $admin->id,
        'notes' => 'Brought to school',
    ]);
});

it('shows incomplete school lists and hides a completed list', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->create(['name' => '2026']);
    $incompleteLearner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $completeLearner = Learner::factory()->create([
        'first_names' => 'Helvi',
        'surname' => 'Amupolo',
    ]);
    $paidItem = EnrolmentItem::factory()->received()->create(['name' => 'Term 1 toiletries']);
    $receivedItem = EnrolmentItem::factory()->received()->create(['name' => 'Term 2 toiletries']);

    $incompleteApplication = Application::factory()->enrolled()->create([
        'learner_id' => $incompleteLearner->id,
        'academic_year_id' => $academicYear->id,
    ]);
    FinancialAgreement::factory()->create(['application_id' => $incompleteApplication->id]);
    LearnerEnrolmentItem::factory()->create([
        'learner_id' => $incompleteLearner->id,
        'application_id' => $incompleteApplication->id,
        'academic_year_id' => $academicYear->id,
        'enrolment_item_id' => $paidItem->id,
        'status' => LearnerEnrolmentItemStatus::Outstanding,
    ]);

    $completeApplication = Application::factory()->enrolled()->create([
        'learner_id' => $completeLearner->id,
        'academic_year_id' => $academicYear->id,
    ]);
    FinancialAgreement::factory()->create(['application_id' => $completeApplication->id]);
    LearnerEnrolmentItem::factory()->received()->create([
        'learner_id' => $completeLearner->id,
        'application_id' => $completeApplication->id,
        'academic_year_id' => $academicYear->id,
        'enrolment_item_id' => $paidItem->id,
    ]);
    LearnerEnrolmentItem::factory()->received()->create([
        'learner_id' => $completeLearner->id,
        'application_id' => $completeApplication->id,
        'academic_year_id' => $academicYear->id,
        'enrolment_item_id' => $receivedItem->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/school-lists')
        ->assertOk()
        ->assertSee('Anna Shilongo')
        ->assertSee('data-row-href="'.route('admin.school-lists.show', $incompleteApplication).'"', false)
        ->assertDontSee('Helvi Amupolo');

    $this->actingAs($admin)
        ->get('/admin/school-lists?completion=complete')
        ->assertOk()
        ->assertSee('Helvi Amupolo')
        ->assertDontSee('Anna Shilongo');
});

it('shows the school list summary on the learner page', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $application = Application::factory()->enrolled()->create([
        'learner_id' => $learner->id,
    ]);
    LearnerEnrolmentItem::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $application->academic_year_id,
        'enrolment_item_id' => EnrolmentItem::factory()->received()->create([
            'name' => 'Term 2 toiletries',
        ])->id,
        'status' => LearnerEnrolmentItemStatus::Outstanding,
    ]);
    LearnerEnrolmentItem::factory()->received()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $application->academic_year_id,
        'enrolment_item_id' => EnrolmentItem::factory()->received()->create([
            'name' => 'Term 1 toiletries',
        ])->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/learners/'.$learner->id)
        ->assertOk()
        ->assertSee('School list')
        ->assertSee('1 / 2 done')
        ->assertSeeInOrder(['Done', 'Term 1 toiletries', 'Not Done', 'Term 2 toiletries'])
        ->assertSee('Open checklist');
});

it('updates a catalog name without resetting an existing child list mark', function () {
    $admin = User::factory()->create();
    $enrolmentItem = EnrolmentItem::factory()->received()->create([
        'name' => 'Term 1 toiletries',
        'description' => 'Soap and toilet paper',
    ]);
    $learnerItem = LearnerEnrolmentItem::factory()->received()->create([
        'enrolment_item_id' => $enrolmentItem->id,
        'notes' => 'Brought to school',
    ]);

    $this->actingAs($admin)
        ->put('/admin/enrolment-items/'.$enrolmentItem->id, [
            'name' => 'Term 1 hygiene pack',
            'description' => 'Soap, toilet paper, and tissues',
            'school_class_id' => '',
        ])
        ->assertRedirect(route('admin.enrolment-items.show', $enrolmentItem));

    $this->assertDatabaseHas('enrolment_items', [
        'id' => $enrolmentItem->id,
        'name' => 'Term 1 hygiene pack',
        'description' => 'Soap, toilet paper, and tissues',
    ]);
    $this->assertDatabaseHas('learner_enrolment_items', [
        'id' => $learnerItem->id,
        'status' => LearnerEnrolmentItemStatus::Received->value,
        'notes' => 'Brought to school',
    ]);
});

it('sorts the school list table by learner', function (string $direction, array $order) {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create();
    $anna = Learner::factory()->create(['first_names' => 'Anna', 'surname' => 'Zulu']);
    $ben = Learner::factory()->create(['first_names' => 'Ben', 'surname' => 'Alpha']);
    Application::factory()->enrolled()->create([
        'learner_id' => $anna->id,
        'academic_year_id' => $academicYear->id,
    ]);
    Application::factory()->enrolled()->create([
        'learner_id' => $ben->id,
        'academic_year_id' => $academicYear->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/school-lists?completion=all&sort=learner&direction='.$direction)
        ->assertOk()
        ->assertSeeInOrder($order);
})->with([
    'ascending' => ['asc', ['Ben Alpha', 'Anna Zulu']],
    'descending' => ['desc', ['Anna Zulu', 'Ben Alpha']],
]);

it('makes each list item table row open the item page', function () {
    $admin = User::factory()->create();
    $enrolmentItem = EnrolmentItem::factory()->create([
        'name' => 'Clickable list item',
    ]);

    $this->actingAs($admin)
        ->get('/admin/enrolment-items')
        ->assertOk()
        ->assertSee('New list item')
        ->assertSee('data-row-href="'.route('admin.enrolment-items.show', $enrolmentItem).'"', false);
});

it('sorts the list items table by item name', function (string $direction, array $order) {
    $admin = User::factory()->create();
    EnrolmentItem::factory()->create(['name' => 'Zebra jersey', 'sort_order' => 1]);
    EnrolmentItem::factory()->create(['name' => 'Alpha hat', 'sort_order' => 2]);

    $this->actingAs($admin)
        ->get('/admin/enrolment-items?sort=item&direction='.$direction)
        ->assertOk()
        ->assertSeeInOrder($order);
})->with([
    'ascending' => ['asc', ['Alpha hat', 'Zebra jersey']],
    'descending' => ['desc', ['Zebra jersey', 'Alpha hat']],
]);

it('ignores an unknown list items table sort column', function () {
    $admin = User::factory()->create();
    EnrolmentItem::factory()->create(['name' => 'First catalog item', 'sort_order' => 1]);
    EnrolmentItem::factory()->create(['name' => 'Second catalog item', 'sort_order' => 2]);

    $this->actingAs($admin)
        ->get('/admin/enrolment-items?sort=code&direction=desc')
        ->assertOk()
        ->assertSeeInOrder(['First catalog item', 'Second catalog item']);
});

it('hides retired catalog items from the live list items page', function () {
    $this->seed(EnrolmentItemSeeder::class);
    $admin = User::factory()->create();
    EnrolmentItem::factory()->paid()->create([
        'code' => 'registration_fee',
        'name' => 'Registration fee',
        'is_active' => false,
    ]);

    $this->actingAs($admin)
        ->get('/admin/enrolment-items')
        ->assertOk()
        ->assertSee('Term 1 toiletries')
        ->assertDontSee('Registration fee');
});

it('shows three toiletries on a live school list', function () {
    $this->seed(EnrolmentItemSeeder::class);
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2026',
        'starts_on' => '2026-01-01',
        'ends_on' => '2026-12-31',
    ]);
    $schoolClass = SchoolClass::factory()->create(['name' => 'Nursery']);
    $learner = Learner::factory()->make([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
        'date_of_birth' => '2022-03-12',
        'gender' => Gender::Female,
    ]);

    $this->actingAs($admin)
        ->post('/admin/applications', schoolListApplicationPayload($academicYear, $schoolClass, $learner))
        ->assertRedirect();

    $application = Application::query()->first();

    $this->actingAs($admin)
        ->get('/admin/school-lists?completion=all')
        ->assertOk()
        ->assertSee('0 / 3 done');

    $this->actingAs($admin)
        ->get('/admin/school-lists/'.$application->id)
        ->assertOk()
        ->assertSee('Term 1 toiletries')
        ->assertSee('0 / 3 done')
        ->assertDontSee('Registration fee')
        ->assertDontSee('Amount');
});

it('keeps retired items visible on an archived school list', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->create(['name' => '2026']);
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $application = Application::factory()->enrolled()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $academicYear->id,
        'archived_at' => now(),
    ]);
    $retiredItem = EnrolmentItem::factory()->paid()->create([
        'code' => 'registration_fee',
        'name' => 'Registration fee',
        'is_active' => false,
    ]);
    LearnerEnrolmentItem::factory()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'enrolment_item_id' => $retiredItem->id,
        'archived_at' => now(),
        'amount' => '100.00',
    ]);

    $this->actingAs($admin)
        ->get('/admin/archives/school-lists/'.$application->id)
        ->assertOk()
        ->assertSee('Registration fee')
        ->assertSee('N$ 100.00')
        ->assertSee('Amount');
});
