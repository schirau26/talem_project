<?php

namespace App\Actions;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Teacher;

class AssignTeacherToClass
{
    /**
     * Attach a teacher to a class for one academic year.
     */
    public function handle(SchoolClass $schoolClass, Teacher $teacher, AcademicYear $academicYear): void
    {
        $alreadyAssigned = $schoolClass->teachers()
            ->wherePivot('academic_year_id', $academicYear->id)
            ->whereKey($teacher->id)
            ->exists();

        if ($alreadyAssigned) {
            return;
        }

        $schoolClass->teachers()->attach($teacher->id, [
            'academic_year_id' => $academicYear->id,
        ]);
    }
}
