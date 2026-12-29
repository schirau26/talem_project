<?php

namespace App\Http\Requests;

use App\Models\TermDate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTermDateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', TermDate::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('term_dates', 'name')->where(
                    fn ($query) => $query->where('academic_year_id', $this->integer('academic_year_id')),
                ),
            ],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ];
    }
}
