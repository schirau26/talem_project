<?php

namespace Database\Seeders;

use App\Models\SchoolClass;
use Illuminate\Database\Seeder;

class SchoolClassSeeder extends Seeder
{
    /**
     * Seed the school's current class list.
     */
    public function run(): void
    {
        $classes = [
            ['name' => 'Nursery', 'sort_order' => 1],
            ['name' => 'Early Childhood Development (ECD) 1', 'sort_order' => 2],
            ['name' => 'Early Childhood Development (ECD) 2', 'sort_order' => 3],
            ['name' => 'Pre-Primary', 'sort_order' => 4],
        ];

        foreach ($classes as $class) {
            SchoolClass::query()->updateOrCreate(
                ['name' => $class['name']],
                $class,
            );
        }

        SchoolClass::query()
            ->whereIn('name', [
                'Early Childhood Development (ECD)',
                'Grade 1',
                'Grade 2',
                'Grade 3',
                'Grade 4',
                'Grade 5',
                'Grade 6',
                'Grade 7',
            ])
            ->whereDoesntHave('applications')
            ->whereDoesntHave('enrolmentItems')
            ->whereDoesntHave('teachers')
            ->delete();
    }
}
