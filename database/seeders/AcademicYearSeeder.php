<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use Illuminate\Database\Seeder;

class AcademicYearSeeder extends Seeder
{
    /**
     * Seed the 2026 and 2027 admission years without removing other school years.
     */
    public function run(): void
    {
        $currentYearExists = AcademicYear::query()->where('is_current', true)->exists();

        $academicYear = AcademicYear::query()->firstOrCreate(
            ['name' => '2026'],
            [
                'starts_on' => '2026-01-01',
                'ends_on' => '2026-12-31',
                'is_current' => ! $currentYearExists,
            ],
        );

        AcademicYear::query()->firstOrCreate(
            ['name' => '2027'],
            [
                'starts_on' => '2027-01-01',
                'ends_on' => '2027-12-31',
                'is_current' => false,
            ],
        );

        if (! AcademicYear::query()->where('is_current', true)->exists()) {
            $academicYear->update(['is_current' => true]);
        }
    }
}
