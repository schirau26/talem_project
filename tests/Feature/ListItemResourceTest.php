<?php

use App\Actions\GenerateLearnerEnrolmentItems;
use App\Enums\Gender;
use App\Enums\LearnerEnrolmentItemStatus;
use App\Enums\PaymentMethod;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\EnrolmentItem;
use App\Models\Guardian;
use App\Models\Learner;
use App\Models\LearnerEnrolmentItem;
use App\Models\SchoolClass;
use App\Models\User;
use Database\Seeders\EnrolmentItemSeeder;

/**
 * @return array{nursery: SchoolClass, ecd: SchoolClass, prePrimary: SchoolClass}
 */
function listItemSchoolClasses(): array
{
    return [
        'nursery' => SchoolClass::factory()->create(['name' => 'Nursery', 'sort_order' => 1]),
        'ecd' => SchoolClass::factory()->create(['name' => 'Early Childhood Development (ECD)', 'sort_order' => 2]),
        'prePrimary' => SchoolClass::factory()->create(['name' => 'Pre-Primary', 'sort_order' => 3]),
    ];
}

function listItemApplication(AcademicYear $academicYear, SchoolClass $schoolClass, string $firstNames): Application
{
    $learner = Learner::factory()->create([
        'first_names' => $firstNames,
        'surname' => 'Shilongo',
        'gender' => Gender::Female,
    ]);

    return Application::factory()->enrolled()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
    ]);
}

/**
 * @return array<string, mixed>
 */
function listItemApplicationPayload(AcademicYear $academicYear, SchoolClass $schoolClass, Learner $learner, Guardian $guardian): array
{
    return [
        'learner' => [
            'id' => $learner->id,
            'first_names' => $learner->first_names,
            'surname' => $learner->surname,
            'date_of_birth' => $learner->date_of_birth->toDateString(),
            'gender' => $learner->gender->value,
        ],
        'primary_guardian' => [
            'id' => $guardian->id,
            'first_names' => $guardian->first_names,
            'surname' => $guardian->surname,
            'relationship' => 'Mother',
        ],
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
        'is_reregistration' => '0',
        'financial_agreement' => [
            'payment_method' => PaymentMethod::Monthly->value,
            'amount_per_month' => '500.00',
            'payment_starts_on' => $academicYear->starts_on?->toDateString(),
        ],
    ];
}

it('redirects guests away from list items', function () {
    $this->get('/admin/enrolment-items')
        ->assertRedirect('/admin/login');
});

it('creates a list item for all classes', function () {
    $admin = User::factory()->create();
    listItemSchoolClasses();

    $this->actingAs($admin)
        ->post('/admin/enrolment-items', [
            'name' => 'Sun hat',
            'description' => 'Navy hat with the school badge',
            'school_class_id' => '',
        ])
        ->assertRedirect();

    $enrolmentItem = EnrolmentItem::query()->where('name', 'Sun hat')->first();

    expect($enrolmentItem)->not->toBeNull()
        ->and($enrolmentItem->school_class_id)->toBeNull()
        ->and($enrolmentItem->is_active)->toBeTrue()
        ->and($enrolmentItem->amount)->toBeNull();
});

it('shows the applies to dropdown with all classes and the three school classes', function () {
    $admin = User::factory()->create();
    listItemSchoolClasses();

    $this->actingAs($admin)
        ->get('/admin/enrolment-items/create')
        ->assertOk()
        ->assertSee('All classes')
        ->assertSee('Nursery')
        ->assertSee('Early Childhood Development (ECD)')
        ->assertSee('Pre-Primary')
        ->assertDontSee('Amount');
});

it('requires a list item name', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->from('/admin/enrolment-items/create')
        ->post('/admin/enrolment-items', [
            'name' => '',
            'description' => 'Missing name',
        ])
        ->assertRedirect('/admin/enrolment-items/create')
        ->assertSessionHasErrors(['name' => 'The name field is required.']);
});

it('escapes dangerous list item names on the catalog page', function () {
    $admin = User::factory()->create();
    EnrolmentItem::factory()->received()->create([
        'name' => '<script>alert("xss")</script>',
    ]);

    $this->actingAs($admin)
        ->get('/admin/enrolment-items')
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert("xss")</script>', false);
});

it('adds an all-classes item to nursery, ecd, and pre-primary learners', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create();
    $classes = listItemSchoolClasses();
    $nurseryApplication = listItemApplication($academicYear, $classes['nursery'], 'Anna');
    $ecdApplication = listItemApplication($academicYear, $classes['ecd'], 'Ben');
    $prePrimaryApplication = listItemApplication($academicYear, $classes['prePrimary'], 'Cara');

    $this->actingAs($admin)
        ->post('/admin/enrolment-items', [
            'name' => 'Water bottle',
            'description' => 'Named bottle',
            'school_class_id' => '',
        ])
        ->assertRedirect();

    $itemId = EnrolmentItem::query()->where('name', 'Water bottle')->value('id');

    $this->assertDatabaseHas('learner_enrolment_items', [
        'application_id' => $nurseryApplication->id,
        'enrolment_item_id' => $itemId,
        'status' => LearnerEnrolmentItemStatus::Outstanding->value,
    ]);
    $this->assertDatabaseHas('learner_enrolment_items', [
        'application_id' => $ecdApplication->id,
        'enrolment_item_id' => $itemId,
    ]);
    $this->assertDatabaseHas('learner_enrolment_items', [
        'application_id' => $prePrimaryApplication->id,
        'enrolment_item_id' => $itemId,
    ]);
});

it('adds a nursery item only to nursery learners', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create();
    $classes = listItemSchoolClasses();
    $nurseryApplication = listItemApplication($academicYear, $classes['nursery'], 'Anna');
    $ecdApplication = listItemApplication($academicYear, $classes['ecd'], 'Ben');

    $this->actingAs($admin)
        ->post('/admin/enrolment-items', [
            'name' => 'Nursery nap mat',
            'school_class_id' => $classes['nursery']->id,
        ])
        ->assertRedirect();

    $itemId = EnrolmentItem::query()->where('name', 'Nursery nap mat')->value('id');

    $this->assertDatabaseHas('learner_enrolment_items', [
        'application_id' => $nurseryApplication->id,
        'enrolment_item_id' => $itemId,
    ]);
    $this->assertDatabaseMissing('learner_enrolment_items', [
        'application_id' => $ecdApplication->id,
        'enrolment_item_id' => $itemId,
    ]);

    $this->actingAs($admin)
        ->get('/admin/school-lists/'.$nurseryApplication->id)
        ->assertOk()
        ->assertSee('Nursery nap mat');

    $this->actingAs($admin)
        ->get('/admin/school-lists/'.$ecdApplication->id)
        ->assertOk()
        ->assertDontSee('Nursery nap mat');
});

it('moves an outstanding item when applies to changes', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create();
    $classes = listItemSchoolClasses();
    $nurseryApplication = listItemApplication($academicYear, $classes['nursery'], 'Anna');
    $ecdApplication = listItemApplication($academicYear, $classes['ecd'], 'Ben');
    $enrolmentItem = EnrolmentItem::factory()->received()->create([
        'name' => 'Spare jersey',
        'school_class_id' => $classes['nursery']->id,
    ]);

    app(GenerateLearnerEnrolmentItems::class)->ensureForApplications();

    $this->actingAs($admin)
        ->put('/admin/enrolment-items/'.$enrolmentItem->id, [
            'name' => 'Spare jersey',
            'school_class_id' => $classes['ecd']->id,
        ])
        ->assertRedirect(route('admin.enrolment-items.show', $enrolmentItem));

    $this->assertDatabaseMissing('learner_enrolment_items', [
        'application_id' => $nurseryApplication->id,
        'enrolment_item_id' => $enrolmentItem->id,
    ]);
    $this->assertDatabaseHas('learner_enrolment_items', [
        'application_id' => $ecdApplication->id,
        'enrolment_item_id' => $enrolmentItem->id,
        'status' => LearnerEnrolmentItemStatus::Outstanding->value,
    ]);
});

it('blocks changing applies to after a learner who would lose the item has received it', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create();
    $classes = listItemSchoolClasses();
    $application = listItemApplication($academicYear, $classes['nursery'], 'Anna');
    $enrolmentItem = EnrolmentItem::factory()->received()->create([
        'name' => 'Shared towel',
        'school_class_id' => null,
    ]);

    app(GenerateLearnerEnrolmentItems::class)->handle($application);

    $learnerItem = LearnerEnrolmentItem::query()
        ->where('application_id', $application->id)
        ->where('enrolment_item_id', $enrolmentItem->id)
        ->first();

    $this->actingAs($admin)
        ->patch('/admin/learner-enrolment-items/'.$learnerItem->id, [
            'status' => LearnerEnrolmentItemStatus::Received->value,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->from('/admin/enrolment-items/'.$enrolmentItem->id.'/edit')
        ->put('/admin/enrolment-items/'.$enrolmentItem->id, [
            'name' => 'Shared towel',
            'school_class_id' => $classes['ecd']->id,
        ])
        ->assertRedirect('/admin/enrolment-items/'.$enrolmentItem->id.'/edit')
        ->assertSessionHasErrors(['school_class_id' => 'This list item cannot change Applies to while a learner who would lose it has already received it.']);

    $this->assertDatabaseHas('enrolment_items', [
        'id' => $enrolmentItem->id,
        'school_class_id' => null,
    ]);
});

it('blocks deleting a list item after a learner has received it', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create();
    $classes = listItemSchoolClasses();
    $application = listItemApplication($academicYear, $classes['nursery'], 'Anna');
    $enrolmentItem = EnrolmentItem::factory()->received()->create([
        'name' => 'Received jersey',
    ]);

    app(GenerateLearnerEnrolmentItems::class)->handle($application);

    $learnerItem = LearnerEnrolmentItem::query()
        ->where('application_id', $application->id)
        ->where('enrolment_item_id', $enrolmentItem->id)
        ->first();

    $this->actingAs($admin)
        ->patch('/admin/learner-enrolment-items/'.$learnerItem->id, [
            'status' => LearnerEnrolmentItemStatus::Received->value,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->from('/admin/enrolment-items/'.$enrolmentItem->id)
        ->delete('/admin/enrolment-items/'.$enrolmentItem->id)
        ->assertRedirect('/admin/enrolment-items/'.$enrolmentItem->id)
        ->assertSessionHasErrors(['enrolment_item' => 'This list item cannot be deleted while a learner has already received it.']);

    $this->assertDatabaseHas('enrolment_items', [
        'id' => $enrolmentItem->id,
        'is_active' => true,
    ]);
});

it('deletes a list item when every matching learner row is still outstanding', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create();
    $classes = listItemSchoolClasses();
    $application = listItemApplication($academicYear, $classes['nursery'], 'Anna');
    $enrolmentItem = EnrolmentItem::factory()->received()->create([
        'name' => 'Unused lunch box',
    ]);

    app(GenerateLearnerEnrolmentItems::class)->handle($application);

    $this->actingAs($admin)
        ->delete('/admin/enrolment-items/'.$enrolmentItem->id)
        ->assertRedirect(route('admin.enrolment-items.index'));

    $this->assertDatabaseMissing('enrolment_items', [
        'id' => $enrolmentItem->id,
    ]);
    $this->assertDatabaseMissing('learner_enrolment_items', [
        'application_id' => $application->id,
        'enrolment_item_id' => $enrolmentItem->id,
    ]);
});

it('updates a learner school list when the application class changes', function () {
    $this->seed(EnrolmentItemSeeder::class);
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $classes = listItemSchoolClasses();
    $learner = Learner::factory()->make([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
        'date_of_birth' => '2022-03-12',
        'gender' => Gender::Female,
    ]);
    $nurseryItem = EnrolmentItem::factory()->received()->create([
        'name' => 'Nursery nap mat',
        'school_class_id' => $classes['nursery']->id,
    ]);
    $ecdItem = EnrolmentItem::factory()->received()->create([
        'name' => 'ECD puzzle',
        'school_class_id' => $classes['ecd']->id,
    ]);

    $this->actingAs($admin)
        ->post('/admin/applications', [
            'learner' => [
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
            'school_class_id' => $classes['nursery']->id,
            'is_reregistration' => '0',
            'financial_agreement' => [
                'payment_method' => PaymentMethod::Monthly->value,
                'amount_per_month' => '500.00',
                'payment_starts_on' => $academicYear->starts_on?->toDateString(),
            ],
        ])
        ->assertRedirect();

    $application = Application::query()->first();
    $application->load('learner');
    $guardian = Guardian::factory()->create();
    $application->learner->guardians()->attach($guardian->id, [
        'relationship' => 'Mother',
        'is_primary' => true,
    ]);

    $this->assertDatabaseHas('learner_enrolment_items', [
        'application_id' => $application->id,
        'enrolment_item_id' => $nurseryItem->id,
    ]);
    $this->assertDatabaseMissing('learner_enrolment_items', [
        'application_id' => $application->id,
        'enrolment_item_id' => $ecdItem->id,
    ]);

    $this->actingAs($admin)
        ->put('/admin/applications/'.$application->id, listItemApplicationPayload(
            $academicYear,
            $classes['ecd'],
            $application->learner,
            $guardian,
        ))
        ->assertRedirect();

    $this->assertDatabaseMissing('learner_enrolment_items', [
        'application_id' => $application->id,
        'enrolment_item_id' => $nurseryItem->id,
    ]);
    $this->assertDatabaseHas('learner_enrolment_items', [
        'application_id' => $application->id,
        'enrolment_item_id' => $ecdItem->id,
        'status' => LearnerEnrolmentItemStatus::Outstanding->value,
    ]);
});

it('keeps retired items visible on an archived school list after catalog deletes', function () {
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
    $retiredItem = EnrolmentItem::factory()->received()->create([
        'name' => 'Old towel',
        'is_active' => false,
    ]);
    LearnerEnrolmentItem::factory()->received()->create([
        'learner_id' => $learner->id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'enrolment_item_id' => $retiredItem->id,
        'archived_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get('/admin/archives/school-lists/'.$application->id)
        ->assertOk()
        ->assertSee('Old towel');
});
