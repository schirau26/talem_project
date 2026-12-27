<?php

namespace App\Http\Requests;

use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\TermDate;
use App\Support\ClassRegisterWeeks;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DownloadClassRegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', SchoolClass::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'term_date_id' => ['required', 'integer', 'exists:term_dates,id'],
            'teacher_id' => ['required', 'integer', 'exists:teachers,id'],
            'monday_mode' => ['required', 'string', Rule::in(['auto', 'manual'])],
            'starts_on' => ['nullable', 'required_if:monday_mode,manual', 'date'],
            'weeks' => ['required', 'integer', 'min:1', 'max:5'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'starts_on.required_if' => 'Choose the Monday the register should start from.',
            'weeks.max' => 'A class register can cover at most 5 weeks.',
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $termDate = TermDate::query()->find($this->integer('term_date_id'));
                $schoolClass = SchoolClass::query()->find($this->integer('school_class_id'));
                $teacher = Teacher::query()->find($this->integer('teacher_id'));

                if ($termDate === null || $schoolClass === null || $teacher === null) {
                    return;
                }

                $monday = $this->startMonday();

                if ($this->string('monday_mode')->toString() === 'manual' && ! $monday->isMonday()) {
                    $validator->errors()->add('starts_on', 'The start date must be a Monday.');

                    return;
                }

                $teacherAssigned = $schoolClass->teachers()
                    ->wherePivot('academic_year_id', $termDate->academic_year_id)
                    ->whereKey($teacher->id)
                    ->exists();

                if (! $teacherAssigned) {
                    $validator->errors()->add('teacher_id', 'Choose a teacher assigned to this class for the term year.');
                }

                foreach (ClassRegisterWeeks::fridays($monday, $this->integer('weeks')) as $friday) {
                    if ($friday->lt($termDate->starts_on) || $friday->gt($termDate->ends_on)) {
                        $validator->errors()->add('weeks', 'The selected weeks must fall inside the term dates.');

                        return;
                    }
                }
            },
        ];
    }

    public function startMonday(): Carbon
    {
        if ($this->string('monday_mode')->toString() === 'manual') {
            return Carbon::parse($this->string('starts_on')->toString(), 'Africa/Windhoek')->startOfDay();
        }

        return ClassRegisterWeeks::nextMonday();
    }

    protected function getRedirectUrl(): string
    {
        return route('admin.class-register.index', array_filter([
            'school_class_id' => $this->input('school_class_id'),
            'term_date_id' => $this->input('term_date_id'),
        ]));
    }
}
