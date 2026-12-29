<?php

namespace App\Http\Requests;

use App\Models\SchoolClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSchoolClassTeacherRequest extends FormRequest
{
    public function authorize(): bool
    {
        $schoolClass = $this->route('school_class');

        return $schoolClass instanceof SchoolClass
            && ($this->user()?->can('update', $schoolClass) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'teacher_id' => [
                'required',
                'integer',
                Rule::exists('teachers', 'id')->where('is_active', true),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'teacher_id.exists' => 'Choose an active teacher.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['academic_year_id', 'teacher_id'])) {
                    return;
                }

                $schoolClass = $this->route('school_class');

                if (! $schoolClass instanceof SchoolClass) {
                    return;
                }

                $alreadyAssigned = $schoolClass->teachers()
                    ->wherePivot('academic_year_id', $this->integer('academic_year_id'))
                    ->whereKey($this->integer('teacher_id'))
                    ->exists();

                if ($alreadyAssigned) {
                    $validator->errors()->add('teacher_id', 'This teacher is already assigned to the class for that academic year.');
                }
            },
        ];
    }
}
