<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use Illuminate\Database\Seeder;

class AcademicYearSeeder extends Seeder
{
    /**
     * Seed the 2026 admission year as the current school year.
     */
    public function run(): void
    {
        AcademicYear::query()->update(['is_current' => false]);

        AcademicYear::query()->updateOrCreate(
            ['name' => '2026'],
            [
                'starts_on' => '2026-01-01',
                'ends_on' => '2026-12-31',
                'is_current' => true,
            ],
        );

        AcademicYear::query()
            ->where('name', '!=', '2026')
            ->whereDoesntHave('applications')
            ->whereDoesntHave('invoices')
            ->whereDoesntHave('feeSchedule')
            ->whereDoesntHave('teachers')
            ->delete();
    }
}
