<?php

namespace App\Http\Requests;

use App\Models\SchoolClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateSchoolClassRequest extends StoreSchoolClassRequest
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
        $schoolClass = $this->route('school_class');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('school_classes', 'name')->ignore($schoolClass),
            ],
            'sort_order' => ['required', 'integer', 'min:0'],
        ];
    }
}
