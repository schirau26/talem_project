<?php

namespace App\Http\Requests;

use App\Models\SchoolListFee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSchoolListFeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $schoolListFee = $this->route('school_list_fee');

        return $schoolListFee instanceof SchoolListFee
            && ($this->user()?->can('update', $schoolListFee) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'reregistration_amount' => filled($this->input('reregistration_amount')) ? $this->input('reregistration_amount') : null,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'reregistration_amount' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
        ];
    }
}
