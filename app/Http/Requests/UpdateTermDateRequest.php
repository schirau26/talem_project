<?php

namespace App\Http\Requests;

use App\Models\TermDate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateTermDateRequest extends StoreTermDateRequest
{
    public function authorize(): bool
    {
        $termDate = $this->route('term_date');

        return $termDate instanceof TermDate
            && ($this->user()?->can('update', $termDate) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $termDate = $this->route('term_date');

        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('term_dates', 'name')
                    ->where(fn ($query) => $query->where('academic_year_id', $this->integer('academic_year_id')))
                    ->ignore($termDate),
            ],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ];
    }
}
