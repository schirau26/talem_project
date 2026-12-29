<?php

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\User;

it('assigns a teacher to a class for an academic year', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create(['name' => 'Grade 1']);
    $teacher = Teacher::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
    ]);

    $this->actingAs($admin)
        ->post('/admin/school-classes/'.$schoolClass->id.'/teachers', [
            'academic_year_id' => $academicYear->id,
            'teacher_id' => $teacher->id,
        ])
        ->assertRedirect(route('admin.school-classes.show', [
            'school_class' => $schoolClass,
            'academic_year_id' => $academicYear->id,
        ]));

    $this->assertDatabaseHas('academic_year_school_class_teacher', [
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
        'teacher_id' => $teacher->id,
    ]);
});

it('lets the same teacher take another class in the same year', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $gradeOne = SchoolClass::factory()->create(['name' => 'Grade 1']);
    $gradeTwo = SchoolClass::factory()->create(['name' => 'Grade 2']);
    $teacher = Teacher::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
    ]);

    $gradeOne->teachers()->attach($teacher->id, ['academic_year_id' => $academicYear->id]);

    $this->actingAs($admin)
        ->post('/admin/school-classes/'.$gradeTwo->id.'/teachers', [
            'academic_year_id' => $academicYear->id,
            'teacher_id' => $teacher->id,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('academic_year_school_class_teacher', [
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $gradeTwo->id,
        'teacher_id' => $teacher->id,
    ]);
});

it('lets a class have two teachers in the same year', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create(['name' => 'Grade 1']);
    $firstTeacher = Teacher::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
    ]);
    $secondTeacher = Teacher::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Amutenya',
    ]);

    $schoolClass->teachers()->attach($firstTeacher->id, ['academic_year_id' => $academicYear->id]);

    $this->actingAs($admin)
        ->post('/admin/school-classes/'.$schoolClass->id.'/teachers', [
            'academic_year_id' => $academicYear->id,
            'teacher_id' => $secondTeacher->id,
        ])
        ->assertRedirect();

    expect($schoolClass->teachers()->wherePivot('academic_year_id', $academicYear->id)->count())->toBe(2);
});

it('rejects assigning the same teacher twice to the same class and year', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create(['name' => 'Grade 1']);
    $teacher = Teacher::factory()->create();

    $schoolClass->teachers()->attach($teacher->id, ['academic_year_id' => $academicYear->id]);

    $this->actingAs($admin)
        ->from('/admin/school-classes/'.$schoolClass->id)
        ->post('/admin/school-classes/'.$schoolClass->id.'/teachers', [
            'academic_year_id' => $academicYear->id,
            'teacher_id' => $teacher->id,
        ])
        ->assertRedirect('/admin/school-classes/'.$schoolClass->id)
        ->assertSessionHasErrors([
            'teacher_id' => 'This teacher is already assigned to the class for that academic year.',
        ]);

    expect($schoolClass->teachers()->wherePivot('academic_year_id', $academicYear->id)->count())->toBe(1);
});

it('rejects assigning an inactive teacher', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create(['name' => 'Grade 1']);
    $teacher = Teacher::factory()->inactive()->create();

    $this->actingAs($admin)
        ->from('/admin/school-classes/'.$schoolClass->id)
        ->post('/admin/school-classes/'.$schoolClass->id.'/teachers', [
            'academic_year_id' => $academicYear->id,
            'teacher_id' => $teacher->id,
        ])
        ->assertRedirect('/admin/school-classes/'.$schoolClass->id)
        ->assertSessionHasErrors(['teacher_id' => 'Choose an active teacher.']);

    $this->assertDatabaseMissing('academic_year_school_class_teacher', [
        'school_class_id' => $schoolClass->id,
        'teacher_id' => $teacher->id,
    ]);
});

it('shows current-year teacher names on the school classes table', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create(['name' => 'Grade 1']);
    $teacher = Teacher::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
    ]);
    $schoolClass->teachers()->attach($teacher->id, ['academic_year_id' => $academicYear->id]);

    $this->actingAs($admin)
        ->get('/admin/school-classes')
        ->assertOk()
        ->assertSee('Maria Shilongo');
});

it('lists assigned classes on the teacher page for the current year', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create(['name' => 'Grade 1']);
    $teacher = Teacher::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
    ]);
    $schoolClass->teachers()->attach($teacher->id, ['academic_year_id' => $academicYear->id]);

    $this->actingAs($admin)
        ->get('/admin/teachers/'.$teacher->id)
        ->assertOk()
        ->assertSee('Grade 1')
        ->assertSee('Assignments are changed on the school class page.');
});

it('blocks deleting a teacher while a class assignment still uses them', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->create(['name' => 'Grade 1']);
    $teacher = Teacher::factory()->create();
    $schoolClass->teachers()->attach($teacher->id, ['academic_year_id' => $academicYear->id]);

    $this->actingAs($admin)
        ->from('/admin/teachers/'.$teacher->id)
        ->delete('/admin/teachers/'.$teacher->id)
        ->assertRedirect('/admin/teachers/'.$teacher->id)
        ->assertSessionHasErrors([
            'teacher' => 'This teacher cannot be deleted while class assignments still use them.',
        ]);

    $this->assertModelExists($teacher);
});
