<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('learners', function (Blueprint $table) {
            $table->string('student_number')->nullable()->unique()->after('id');
        });

        $this->backfillStudentNumbers();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('learners', function (Blueprint $table) {
            $table->dropUnique(['student_number']);
            $table->dropColumn('student_number');
        });
    }

    /**
     * Give every existing learner a student number from their current class and gender.
     */
    protected function backfillStudentNumbers(): void
    {
        $learners = DB::table('learners')->orderBy('id')->get(['id', 'gender']);

        foreach ($learners as $learner) {
            $className = DB::table('applications')
                ->join('academic_years', 'academic_years.id', '=', 'applications.academic_year_id')
                ->join('school_classes', 'school_classes.id', '=', 'applications.school_class_id')
                ->where('applications.learner_id', $learner->id)
                ->orderByDesc('academic_years.is_current')
                ->orderByDesc('academic_years.name')
                ->value('school_classes.name');

            $classLetter = $this->classLetter(is_string($className) ? $className : null);
            $genderLetter = $this->genderLetter(is_string($learner->gender) ? $learner->gender : null);

            if ($classLetter === null || $genderLetter === null) {
                continue;
            }

            $digits = str_pad((string) $learner->id, 3, '0', STR_PAD_LEFT);

            DB::table('learners')
                ->where('id', $learner->id)
                ->update(['student_number' => $classLetter.$genderLetter.$digits]);
        }
    }

    protected function classLetter(?string $className): ?string
    {
        return match ($className) {
            'Nursery' => 'N',
            'Early Childhood Development (ECD)' => 'E',
            'Pre-Primary' => 'P',
            default => null,
        };
    }

    protected function genderLetter(?string $gender): ?string
    {
        return match ($gender) {
            'male' => 'M',
            'female' => 'F',
            default => null,
        };
    }
};
