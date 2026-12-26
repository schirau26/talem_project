<?php

namespace App\Http\Requests;

use App\Models\FeeSchedule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFeeScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', FeeSchedule::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id', Rule::unique('fee_schedules', 'academic_year_id')],
            'due_day' => ['required', 'integer', 'min:1', 'max:28'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'academic_year_id.unique' => 'A fee schedule already exists for this academic year.',
        ];
    }
}
