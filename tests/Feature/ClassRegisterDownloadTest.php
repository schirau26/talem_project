<?php

use App\Actions\AssignTeacherToClass;
use App\Enums\Gender;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Learner;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\TermDate;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Border;

/**
 * @return array{admin: User, schoolClass: SchoolClass, termDate: TermDate, teacher: Teacher, boy: Learner, girl: Learner}
 */
function classRegisterSetup(): array
{
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->nursery()->create();
    $termDate = TermDate::factory()->create([
        'academic_year_id' => $academicYear->id,
        'name' => 'Term 1',
        'starts_on' => '2027-01-13',
        'ends_on' => '2027-04-28',
    ]);
    $teacher = Teacher::factory()->create([
        'first_names' => 'Alina',
        'surname' => 'Shilongo',
    ]);
    app(AssignTeacherToClass::class)->handle($schoolClass, $teacher, $academicYear);

    $boy = Learner::factory()->create([
        'first_names' => 'Ben',
        'surname' => 'Shilongo',
        'gender' => Gender::Male,
        'date_of_birth' => '2022-03-12',
        'student_number' => 'NM001',
    ]);
    $girl = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
        'gender' => Gender::Female,
        'date_of_birth' => '2022-04-08',
        'student_number' => 'NF002',
    ]);

    Application::factory()->enrolled()->create([
        'learner_id' => $boy->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
    ]);
    Application::factory()->enrolled()->create([
        'learner_id' => $girl->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
    ]);

    return compact('admin', 'schoolClass', 'termDate', 'teacher', 'boy', 'girl');
}

function classRegisterQuery(array $setup, array $overrides = []): string
{
    return '/admin/class-register/download?'.http_build_query(array_merge([
        'school_class_id' => $setup['schoolClass']->id,
        'term_date_id' => $setup['termDate']->id,
        'teacher_id' => $setup['teacher']->id,
        'monday_mode' => 'manual',
        'starts_on' => '2027-01-11',
        'weeks' => 5,
    ], $overrides));
}

function classRegisterSheet(string $path)
{
    return IOFactory::load($path)->getActiveSheet();
}

function classRegisterDate(mixed $value): string
{
    if (is_numeric($value)) {
        return Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
    }

    return (string) $value;
}

it('shows the class register form with auto and manual monday choices', function () {
    $this->travelTo('2027-01-10');
    $setup = classRegisterSetup();

    $this->actingAs($setup['admin'])
        ->get('/admin/class-register?school_class_id='.$setup['schoolClass']->id.'&term_date_id='.$setup['termDate']->id)
        ->assertOk()
        ->assertSee('Class register')
        ->assertSee('Nursery')
        ->assertSee('Term 1')
        ->assertSee('Alina Shilongo')
        ->assertSee('Auto (next Monday')
        ->assertSee('Manual')
        ->assertSee('Download Excel');
});

it('redirects guests away from class register downloads', function () {
    $this->get('/admin/class-register')
        ->assertRedirect('/admin/login');

    $this->get('/admin/class-register/download')
        ->assertRedirect('/admin/login');
});

it('downloads a class register using the next monday in auto mode', function () {
    $this->travelTo('2027-01-10');
    $setup = classRegisterSetup();

    $response = $this->actingAs($setup['admin'])
        ->get(classRegisterQuery($setup, [
            'monday_mode' => 'auto',
            'starts_on' => null,
        ]));

    $response
        ->assertOk()
        ->assertDownload('Nursery-Term 1-2027-01-11-register.xlsx');

    $sheet = classRegisterSheet($response->getFile()->getPathname());

    expect(classRegisterDate($sheet->getCell('E3')->getValue()))->toBe('2027-01-15');
});

it('downloads a class register using the monday staff selected', function () {
    $this->travelTo('2027-01-10');
    $setup = classRegisterSetup();

    $response = $this->actingAs($setup['admin'])
        ->get(classRegisterQuery($setup, [
            'starts_on' => '2027-01-18',
            'weeks' => 3,
        ]));

    $response
        ->assertOk()
        ->assertDownload('Nursery-Term 1-2027-01-18-register.xlsx');

    $sheet = classRegisterSheet($response->getFile()->getPathname());

    expect($sheet->getCell('B1')->getValue())->toBe('NURSERY')
        ->and($sheet->getCell('AD1')->getValue())->toBe('Alina Shilongo')
        ->and(classRegisterDate($sheet->getCell('W1')->getValue()))->toBe('2027-04-28')
        ->and($sheet->getCell('A5')->getValue())->toBe('NM001')
        ->and($sheet->getCell('B5')->getValue())->toBe('Shilongo')
        ->and($sheet->getCell('C5')->getValue())->toBe('Ben')
        ->and($sheet->getCell('A8')->getValue())->toBe('NF002')
        ->and($sheet->getCell('C8')->getValue())->toBe('Anna')
        ->and(classRegisterDate($sheet->getCell('E3')->getValue()))->toBe('2027-01-22')
        ->and(classRegisterDate($sheet->getCell('K3')->getValue()))->toBe('2027-01-29')
        ->and(classRegisterDate($sheet->getCell('Q3')->getValue()))->toBe('2027-02-05')
        ->and($sheet->getCell('W3')->getValue())->toBeNull();
});

it('keeps the nursery register layout with empty marking cells and original totals', function () {
    $setup = classRegisterSetup();

    $response = $this->actingAs($setup['admin'])
        ->get(classRegisterQuery($setup));

    $response
        ->assertOk()
        ->assertDownload('Nursery-Term 1-2027-01-11-register.xlsx');

    $sheet = classRegisterSheet($response->getFile()->getPathname());

    expect($sheet->getCell('A2')->getValue())->toBe('ID')
        ->and($sheet->getCell('A5')->getValue())->toBe('NM001')
        ->and($sheet->getCell('A6')->getValue())->toBeNull()
        ->and($sheet->getCell('A7')->getValue())->toBeNull()
        ->and($sheet->getCell('A8')->getValue())->toBe('NF002')
        ->and($sheet->getCell('A9')->getValue())->toBeNull()
        ->and($sheet->getCell('A10')->getValue())->toBeNull()
        ->and($sheet->getCell('E5')->getValue())->toBeNull()
        ->and($sheet->getCell('J5')->getValue())->toBeNull()
        ->and($sheet->getCell('E8')->getValue())->toBeNull()
        ->and($sheet->getStyle('B8')->getFont()->getName())->toBe($sheet->getStyle('B5')->getFont()->getName())
        ->and($sheet->getStyle('B8')->getAlignment()->getHorizontal())->toBe($sheet->getStyle('B5')->getAlignment()->getHorizontal())
        ->and($sheet->getStyle('D8')->getAlignment()->getHorizontal())->toBe($sheet->getStyle('D5')->getAlignment()->getHorizontal())
        ->and($sheet->getStyle('E8')->getFont()->getName())->toBe($sheet->getStyle('E5')->getFont()->getName())
        ->and($sheet->getCell('A11')->getValue())->toBe('Total number of attendance')
        ->and($sheet->getCell('A12')->getValue())->toBe('Total number of absenteeism')
        ->and($sheet->getCell('A13')->getValue())->toBe('Total number of possible attendance')
        ->and($sheet->getCell('B11')->getValue())->toBeNull()
        ->and($sheet->getColumnDimension('A')->getWidth())->toBeGreaterThanOrEqual(8)
        ->and($sheet->getColumnDimension('J')->getWidth())->toBe(3.6640625)
        ->and($sheet->getColumnDimension('P')->getWidth())->toBe(3.6640625)
        ->and($sheet->getColumnDimension('AH')->getWidth())->toBe(3.6640625);
});

it('connects the week ending friday header borders', function () {
    $setup = classRegisterSetup();

    $response = $this->actingAs($setup['admin'])
        ->get(classRegisterQuery($setup));

    $response->assertOk();

    $sheet = classRegisterSheet($response->getFile()->getPathname());

    expect($sheet->getStyle('E2')->getBorders()->getTop()->getBorderStyle())->toBe(Border::BORDER_MEDIUM)
        ->and($sheet->getStyle('D2')->getBorders()->getRight()->getBorderStyle())->toBe(Border::BORDER_DOUBLE)
        ->and($sheet->getStyle('J2')->getBorders()->getRight()->getBorderStyle())->toBe(Border::BORDER_MEDIUM)
        ->and($sheet->getStyle('J3')->getBorders()->getRight()->getBorderStyle())->toBe(Border::BORDER_MEDIUM)
        ->and($sheet->getStyle('K2')->getBorders()->getLeft()->getBorderStyle())->toBe(Border::BORDER_MEDIUM)
        ->and($sheet->getStyle('K3')->getBorders()->getLeft()->getBorderStyle())->toBe(Border::BORDER_MEDIUM)
        ->and($sheet->getStyle('V2')->getBorders()->getTop()->getBorderStyle())->toBe(Border::BORDER_MEDIUM)
        ->and($sheet->getStyle('AH2')->getBorders()->getRight()->getBorderStyle())->toBe(Border::BORDER_MEDIUM)
        ->and($sheet->getCell('A11')->getValue())->toBe('Total number of attendance')
        ->and($sheet->getRowDimension(14)->getVisible())->toBeFalse();
});

it('draws a week-end line as thick as the bottom border', function () {
    $setup = classRegisterSetup();

    $response = $this->actingAs($setup['admin'])
        ->get(classRegisterQuery($setup));

    $response->assertOk();

    $sheet = classRegisterSheet($response->getFile()->getPathname());
    $bottomBorder = $sheet->getStyle('A13')->getBorders()->getBottom()->getBorderStyle();

    expect($bottomBorder)->toBe(Border::BORDER_MEDIUM)
        ->and($sheet->getStyle('J6')->getBorders()->getRight()->getBorderStyle())->toBe($bottomBorder)
        ->and($sheet->getStyle('P6')->getBorders()->getRight()->getBorderStyle())->toBe($bottomBorder)
        ->and($sheet->getStyle('V6')->getBorders()->getRight()->getBorderStyle())->toBe($bottomBorder)
        ->and($sheet->getStyle('AB6')->getBorders()->getRight()->getBorderStyle())->toBe($bottomBorder)
        ->and($sheet->getStyle('AH6')->getBorders()->getRight()->getBorderStyle())->toBe($bottomBorder)
        ->and($sheet->getStyle('J6')->getBorders()->getRight()->getColor()->getRGB())->toBe('000000')
        ->and($sheet->getStyle('J13')->getBorders()->getRight()->getBorderStyle())->toBe($bottomBorder)
        ->and($sheet->getStyle('E6')->getBorders()->getRight()->getBorderStyle())->toBe(Border::BORDER_THIN);
});

it('uses the ecd register sheet and keeps its original totals rows', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->ecd()->create();
    $termDate = TermDate::factory()->create([
        'academic_year_id' => $academicYear->id,
        'name' => 'Term 1',
        'starts_on' => '2027-01-13',
        'ends_on' => '2027-04-28',
    ]);
    $teacher = Teacher::factory()->create([
        'first_names' => 'Victoria',
        'surname' => 'Shilongo',
    ]);
    app(AssignTeacherToClass::class)->handle($schoolClass, $teacher, $academicYear);

    $boy = Learner::factory()->create([
        'first_names' => 'Ben',
        'surname' => 'Shilongo',
        'gender' => Gender::Male,
        'date_of_birth' => '2022-03-12',
        'student_number' => 'EM001',
    ]);
    Application::factory()->enrolled()->create([
        'learner_id' => $boy->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
    ]);

    $response = $this->actingAs($admin)
        ->get('/admin/class-register/download?'.http_build_query([
            'school_class_id' => $schoolClass->id,
            'term_date_id' => $termDate->id,
            'teacher_id' => $teacher->id,
            'monday_mode' => 'manual',
            'starts_on' => '2027-01-11',
            'weeks' => 5,
        ]));

    $response
        ->assertOk()
        ->assertDownload('Early Childhood Development (ECD)-Term 1-2027-01-11-register.xlsx');

    $sheet = classRegisterSheet($response->getFile()->getPathname());

    expect($sheet->getCell('B1')->getValue())->toBe('ECD')
        ->and($sheet->getCell('A2')->getValue())->toBe('ID')
        ->and($sheet->getCell('A5')->getValue())->toBe('EM001')
        ->and($sheet->getCell('A6')->getValue())->toBeNull()
        ->and($sheet->getCell('A7')->getValue())->toBeNull()
        ->and($sheet->getCell('A8')->getValue())->toBe('Total number of attendance')
        ->and($sheet->getCell('A10')->getValue())->toBe('Total number of possible attendance')
        ->and($sheet->getCell('E5')->getValue())->toBeNull();
});

it('inserts extra nursery learner rows above the totals block', function () {
    $setup = classRegisterSetup();

    foreach (range(2, 7) as $number) {
        $boy = Learner::factory()->create([
            'first_names' => 'Boy'.$number,
            'surname' => 'Shilongo',
            'gender' => Gender::Male,
            'date_of_birth' => '2022-03-12',
            'student_number' => 'NM00'.$number,
        ]);
        Application::factory()->enrolled()->create([
            'learner_id' => $boy->id,
            'academic_year_id' => $setup['termDate']->academic_year_id,
            'school_class_id' => $setup['schoolClass']->id,
        ]);
    }

    $response = $this->actingAs($setup['admin'])
        ->get(classRegisterQuery($setup));

    $response->assertOk();

    $sheet = classRegisterSheet($response->getFile()->getPathname());

    expect($sheet->getCell('A5')->getValue())->toBe('NM001')
        ->and($sheet->getCell('A11')->getValue())->toBe('NM007')
        ->and($sheet->getCell('A12')->getValue())->toBeNull()
        ->and($sheet->getCell('A13')->getValue())->toBeNull()
        ->and($sheet->getCell('A14')->getValue())->toBe('NF002')
        ->and($sheet->getCell('A15')->getValue())->toBeNull()
        ->and($sheet->getCell('A16')->getValue())->toBeNull()
        ->and($sheet->getCell('A17')->getValue())->toBe('Total number of attendance')
        ->and($sheet->getCell('E14')->getValue())->toBeNull();
});

it('rejects a start date that is not a monday', function () {
    $setup = classRegisterSetup();

    $this->actingAs($setup['admin'])
        ->from('/admin/class-register')
        ->get(classRegisterQuery($setup, [
            'starts_on' => '2027-01-12',
        ]))
        ->assertRedirect(route('admin.class-register.index', [
            'school_class_id' => $setup['schoolClass']->id,
            'term_date_id' => $setup['termDate']->id,
        ]))
        ->assertSessionHasErrors([
            'starts_on' => 'The start date must be a Monday.',
        ]);
});

it('rejects weeks that fall outside the term dates', function () {
    $setup = classRegisterSetup();

    $this->actingAs($setup['admin'])
        ->from('/admin/class-register')
        ->get(classRegisterQuery($setup, [
            'starts_on' => '2027-04-26',
            'weeks' => 1,
        ]))
        ->assertRedirect(route('admin.class-register.index', [
            'school_class_id' => $setup['schoolClass']->id,
            'term_date_id' => $setup['termDate']->id,
        ]))
        ->assertSessionHasErrors([
            'weeks' => 'The selected weeks must fall inside the term dates.',
        ]);
});
