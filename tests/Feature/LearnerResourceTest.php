<?php

use App\Enums\Gender;
use App\Enums\LearnerEnrolmentItemStatus;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\EnrolmentItem;
use App\Models\Guardian;
use App\Models\Learner;
use App\Models\LearnerEnrolmentItem;
use App\Models\SchoolClass;
use App\Models\User;

it('redirects guests away from the learners table', function () {
    $this->get('/admin/learners')
        ->assertRedirect('/admin/login');
});

it('lists learners for a signed-in admin', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Johannes',
        'surname' => 'Amutenya',
    ]);

    $this->actingAs($admin)
        ->get('/admin/learners')
        ->assertOk()
        ->assertSee($learner->first_names)
        ->assertSee($learner->surname)
        ->assertSee('Filters')
        ->assertSee('All learners')
        ->assertSee('Search')
        ->assertSee('Download CSV')
        ->assertSee('Filter by name')
        ->assertSee('Filter by surname')
        ->assertSee('Filter by date of birth')
        ->assertSee('Filter by age')
        ->assertSee('Filter by gender')
        ->assertSee('Filter by class type')
        ->assertSee('Class type')
        ->assertDontSee('Filter by home language')
        ->assertSee('data-row-href="'.route('admin.learners.show', $learner).'"', false)
        ->assertSee('Open '.$learner->full_name)
        ->assertDontSee('Search name')
        ->assertDontSee('Balance');
});

it('keeps the learner edit link on a clickable table row', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Johannes',
        'surname' => 'Amutenya',
    ]);

    $this->actingAs($admin)
        ->get('/admin/learners')
        ->assertOk()
        ->assertSee(route('admin.learners.edit', $learner), false);
});

it('filters the learners table by the selected learner', function () {
    $admin = User::factory()->create();
    $anna = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $ben = Learner::factory()->create([
        'first_names' => 'Ben',
        'surname' => 'Amutenya',
    ]);

    $this->actingAs($admin)
        ->get('/admin/learners?learner_id='.$anna->id)
        ->assertOk()
        ->assertSee('Anna')
        ->assertSee('Shilongo')
        ->assertSee('Ben Amutenya')
        ->assertDontSee('>Ben</a>', false);
});

it('downloads the learners list as csv', function () {
    $admin = User::factory()->create();
    Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);

    $response = $this->actingAs($admin)
        ->get('/admin/learners?export=1');

    $response
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    expect($response->streamedContent())
        ->toContain('Anna')
        ->toContain('Shilongo');
});

it('downloads only the selected learner as csv', function () {
    $admin = User::factory()->create();
    $anna = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    Learner::factory()->create([
        'first_names' => 'Ben',
        'surname' => 'Amutenya',
    ]);

    $response = $this->actingAs($admin)
        ->get('/admin/learners?learner_id='.$anna->id.'&export=1');

    $response
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    expect($response->streamedContent())
        ->toContain('Anna')
        ->toContain('Shilongo')
        ->not->toContain('Ben')
        ->not->toContain('Amutenya');
});

it('filters the learners table by a column', function (string $query) {
    $this->travelTo('2026-12-25');

    $admin = User::factory()->create();
    Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
        'date_of_birth' => '2022-03-12',
        'gender' => Gender::Female,
    ]);
    Learner::factory()->create([
        'first_names' => 'Ben',
        'surname' => 'Amutenya',
        'date_of_birth' => '2018-01-08',
        'gender' => Gender::Male,
    ]);

    $this->actingAs($admin)
        ->get('/admin/learners?'.$query)
        ->assertOk()
        ->assertSee('>Anna</a>', false)
        ->assertDontSee('>Ben</a>', false);
})->with([
    'name' => 'first_names=Ann',
    'surname' => 'surname=Shilongo',
    'date of birth' => 'date_of_birth=2022-03-12',
    'age' => 'age=4',
    'gender' => 'gender=female',
]);

it('filters the learners table by class type', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2026']);
    $nursery = SchoolClass::factory()->nursery()->create();
    $prePrimary = SchoolClass::factory()->create([
        'name' => 'Pre-Primary',
        'sort_order' => 3,
    ]);
    $anna = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $ben = Learner::factory()->create([
        'first_names' => 'Ben',
        'surname' => 'Amutenya',
    ]);
    Application::factory()->enrolled()->create([
        'learner_id' => $anna->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $nursery->id,
    ]);
    Application::factory()->enrolled()->create([
        'learner_id' => $ben->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $prePrimary->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/learners?school_class_id='.$nursery->id)
        ->assertOk()
        ->assertSee('>Anna</a>', false)
        ->assertSee('Nursery')
        ->assertDontSee('>Ben</a>', false);
});

it('uses the current year class type when a learner changed class', function () {
    $admin = User::factory()->create();
    $previousYear = AcademicYear::factory()->create(['name' => '2025']);
    $currentYear = AcademicYear::factory()->current()->create(['name' => '2026']);
    $nursery = SchoolClass::factory()->nursery()->create();
    $ecd = SchoolClass::factory()->create([
        'name' => 'Early Childhood Development (ECD)',
        'sort_order' => 2,
    ]);
    $anna = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    Application::factory()->enrolled()->create([
        'learner_id' => $anna->id,
        'academic_year_id' => $previousYear->id,
        'school_class_id' => $nursery->id,
    ]);
    Application::factory()->enrolled()->create([
        'learner_id' => $anna->id,
        'academic_year_id' => $currentYear->id,
        'school_class_id' => $ecd->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/learners?school_class_id='.$nursery->id)
        ->assertOk()
        ->assertDontSee('>Anna</a>', false);

    $this->actingAs($admin)
        ->get('/admin/learners?school_class_id='.$ecd->id)
        ->assertOk()
        ->assertSee('>Anna</a>', false)
        ->assertSee('Early Childhood Development (ECD)');
});

it('sorts the learners table by class type', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2026']);
    $nursery = SchoolClass::factory()->nursery()->create();
    $prePrimary = SchoolClass::factory()->create([
        'name' => 'Pre-Primary',
        'sort_order' => 3,
    ]);
    $anna = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $ben = Learner::factory()->create([
        'first_names' => 'Ben',
        'surname' => 'Amutenya',
    ]);
    Application::factory()->enrolled()->create([
        'learner_id' => $anna->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $prePrimary->id,
    ]);
    Application::factory()->enrolled()->create([
        'learner_id' => $ben->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $nursery->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/learners?sort=class_type&direction=asc')
        ->assertOk()
        ->assertSeeInOrder(['>Ben</a>', '>Anna</a>'], false);
});

it('sorts the learners table by first name', function (string $direction, array $order) {
    $admin = User::factory()->create();
    Learner::factory()->create([
        'first_names' => 'Zara',
        'surname' => 'Bekker',
        'date_of_birth' => '2020-01-01',
    ]);
    Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
        'date_of_birth' => '2022-03-12',
    ]);

    $this->actingAs($admin)
        ->get('/admin/learners?sort=first_names&direction='.$direction)
        ->assertOk()
        ->assertSeeInOrder($order, false);
})->with([
    'ascending' => ['asc', ['>Anna</a>', '>Zara</a>']],
    'descending' => ['desc', ['>Zara</a>', '>Anna</a>']],
]);

it('ignores an unknown learners table sort column', function () {
    $admin = User::factory()->create();
    Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);

    $this->actingAs($admin)
        ->get('/admin/learners?sort=passport_photo_path&direction=desc')
        ->assertOk()
        ->assertSee('Anna')
        ->assertSee('Sorted ascending');
});

it('escapes a learner column filter value', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/learners?first_names='.urlencode('<script>alert(1)</script>'))
        ->assertOk()
        ->assertSee('value="&lt;script&gt;alert(1)&lt;/script&gt;"', false)
        ->assertDontSee('value="<script>alert(1)</script>"', false);
});

it('escapes a class type name on the learners table', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    Application::factory()->enrolled()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => AcademicYear::factory()->current()->create(['name' => '2026'])->id,
        'school_class_id' => SchoolClass::factory()->create([
            'name' => '<script>alert(1)</script>',
        ])->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/learners')
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('escapes a learner name on the learners table', function () {
    $admin = User::factory()->create();
    Learner::factory()->create([
        'first_names' => '<script>alert(1)</script>',
        'surname' => 'Shilongo',
    ]);

    $this->actingAs($admin)
        ->get('/admin/learners')
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('does not offer a standalone learner create page', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/learners')
        ->assertOk()
        ->assertDontSee('New learner');

    $this->actingAs($admin)
        ->get('/admin/learners/create')
        ->assertNotFound();
});

it('does not create a learner from the learners page', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/learners', [
            'first_names' => 'Johannes',
            'surname' => 'Amutenya',
            'date_of_birth' => '2019-05-20',
            'gender' => Gender::Male->value,
            'nationality' => 'Namibian',
            'home_language' => 'Oshiwambo',
        ])
        ->assertMethodNotAllowed();

    $this->assertDatabaseMissing('learners', [
        'first_names' => 'Johannes',
        'surname' => 'Amutenya',
    ]);
});

it('reminds staff to delete the application instead of deleting a learner', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Johannes',
        'surname' => 'Amutenya',
    ]);

    $this->actingAs($admin)
        ->from('/admin/learners/'.$learner->id)
        ->delete('/admin/learners/'.$learner->id)
        ->assertRedirect('/admin/learners/'.$learner->id)
        ->assertSessionHasErrors(['learner' => 'Delete the application to remove this child.']);

    $this->assertModelExists($learner);
});

it('shows class type and primary parent details on the learner page', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
        'nationality' => 'Namibian',
        'home_language' => 'Afrikaans',
    ]);
    $primaryGuardian = Guardian::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
        'cell_number' => '0812345678',
    ]);
    $secondaryGuardian = Guardian::factory()->create([
        'first_names' => 'Petrus',
        'surname' => 'Shilongo',
        'cell_number' => '0811111111',
    ]);
    $learner->guardians()->attach($primaryGuardian->id, [
        'relationship' => 'Mother',
        'is_primary' => true,
    ]);
    $learner->guardians()->attach($secondaryGuardian->id, [
        'relationship' => 'Father',
        'is_primary' => false,
    ]);
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2026']);
    Application::factory()->enrolled()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => SchoolClass::factory()->create(['name' => 'Pre-Primary'])->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/learners/'.$learner->id)
        ->assertOk()
        ->assertSee('Profile photo')
        ->assertSee('Class type')
        ->assertSee('Pre-Primary')
        ->assertSee('Primary parent')
        ->assertSee('Maria Shilongo')
        ->assertSee('Mother')
        ->assertSee('0812345678')
        ->assertDontSee('Petrus Shilongo')
        ->assertDontSee('0811111111');
});

it('shows placeholders when a learner has no class or primary parent', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/learners/'.$learner->id)
        ->assertOk()
        ->assertSee('Class type')
        ->assertSee('Primary parent')
        ->assertSee('No primary parent linked.');
});

it('escapes a primary parent name on the learner page', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create();
    $guardian = Guardian::factory()->create([
        'first_names' => '<script>alert(1)</script>',
        'surname' => 'Shilongo',
    ]);
    $learner->guardians()->attach($guardian->id, [
        'relationship' => 'Mother',
        'is_primary' => true,
    ]);

    $this->actingAs($admin)
        ->get('/admin/learners/'.$learner->id)
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt; Shilongo', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('marks done school list items with a green check and unfinished items with a red cross', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create();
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
        ->assertSeeInOrder(['Done', 'Term 1 toiletries', 'Not Done', 'Term 2 toiletries'])
        ->assertSee('text-emerald-600', false)
        ->assertSee('text-brand-red', false);
});
