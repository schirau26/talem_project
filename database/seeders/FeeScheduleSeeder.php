<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\FeeSchedule;
use Illuminate\Database\Seeder;

class FeeScheduleSeeder extends Seeder
{
    /**
     * Seed the due day for the current academic year.
     */
    public function run(): void
    {
        $academicYear = AcademicYear::query()->where('is_current', true)->first()
            ?? AcademicYear::query()->first();

        if ($academicYear === null) {
            return;
        }

        FeeSchedule::query()->updateOrCreate(
            [
                'academic_year_id' => $academicYear->id,
            ],
            [
                'due_day' => 5,
            ],
        );
    }
}
