<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\FeeSchedule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;

class FeeScheduleSeeder extends Seeder
{
    /**
     * Seed due day 5 for the current year, 2026, and 2027.
     */
    public function run(): void
    {
        $academicYearIds = AcademicYear::query()
            ->where(function (Builder $query): void {
                $query->where('is_current', true)
                    ->orWhereIn('name', ['2026', '2027']);
            })
            ->pluck('id');

        if ($academicYearIds->isEmpty()) {
            $fallbackYearId = AcademicYear::query()->value('id');

            if ($fallbackYearId === null) {
                return;
            }

            $academicYearIds = collect([$fallbackYearId]);
        }

        foreach ($academicYearIds as $academicYearId) {
            FeeSchedule::query()->updateOrCreate(
                [
                    'academic_year_id' => $academicYearId,
                ],
                [
                    'due_day' => 5,
                ],
            );
        }
    }
}
