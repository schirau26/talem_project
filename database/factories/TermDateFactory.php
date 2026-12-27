<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\TermDate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TermDate>
 */
class TermDateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'academic_year_id' => AcademicYear::factory(),
            'name' => 'Term 1',
            'starts_on' => '2027-01-13',
            'ends_on' => '2027-04-28',
        ];
    }
}
