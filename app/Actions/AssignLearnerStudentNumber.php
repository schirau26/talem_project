<?php

namespace App\Actions;

use App\Enums\Gender;
use App\Models\Learner;

class AssignLearnerStudentNumber
{
    /**
     * Build or refresh a learner's student number from class, gender, and id.
     *
     * Example: Nursery, male, learner 1 becomes NM001.
     */
    public function handle(Learner $learner): void
    {
        $learner->loadMissing(['applications.academicYear', 'applications.schoolClass']);

        $classLetter = $this->classLetter($learner->currentApplication()?->schoolClass?->name);
        $genderLetter = $this->genderLetter($learner->gender);

        if ($classLetter === null || $genderLetter === null) {
            return;
        }

        $digits = str_pad((string) $learner->id, 3, '0', STR_PAD_LEFT);

        $learner->forceFill([
            'student_number' => $classLetter.$genderLetter.$digits,
        ])->save();
    }

    protected function classLetter(?string $className): ?string
    {
        return match ($className) {
            'Nursery' => 'N',
            'Early Childhood Development (ECD)',
            'Early Childhood Development (ECD) 1',
            'Early Childhood Development (ECD) 2' => 'E',
            'Pre-Primary' => 'P',
            default => null,
        };
    }

    protected function genderLetter(?Gender $gender): ?string
    {
        return match ($gender) {
            Gender::Male => 'M',
            Gender::Female => 'F',
            default => null,
        };
    }
}
