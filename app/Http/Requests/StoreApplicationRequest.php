<?php

namespace App\Http\Requests;

use App\Enums\ApplicationStatus;
use App\Enums\Gender;
use App\Enums\PaymentMethod;
use App\Models\Application;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Application::class) ?? false;
    }

    /**
     * Unchecked HTML checkboxes are omitted from the request, so they are stored as false.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_reregistration' => $this->boolean('is_reregistration'),
            'declaration_accepted' => $this->boolean('declaration_accepted'),
            'emergency_transport_allowed' => $this->boolean('emergency_transport_allowed'),
            'learner' => [
                ...($this->input('learner', [])),
                'id' => filled($this->input('learner.id')) ? $this->input('learner.id') : null,
            ],
            'primary_guardian' => [
                ...($this->input('primary_guardian', [])),
                'id' => filled($this->input('primary_guardian.id')) ? $this->input('primary_guardian.id') : null,
            ],
            'secondary_guardian' => [
                ...($this->input('secondary_guardian', [])),
                'id' => filled($this->input('secondary_guardian.id')) ? $this->input('secondary_guardian.id') : null,
            ],
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'learner.id' => ['nullable', 'integer', 'exists:learners,id', Rule::requiredIf($this->boolean('is_reregistration'))],
            'learner.first_names' => ['required', 'string', 'max:255'],
            'learner.surname' => ['required', 'string', 'max:255'],
            'learner.date_of_birth' => ['required', 'date', 'before_or_equal:today'],
            'learner.gender' => ['required', Rule::enum(Gender::class)],
            'learner.nationality' => ['nullable', 'string', 'max:255'],
            'learner.home_language' => ['nullable', 'string', 'max:255'],
            'primary_guardian.id' => ['nullable', 'integer', 'exists:guardians,id'],
            'primary_guardian.first_names' => ['required', 'string', 'max:255'],
            'primary_guardian.surname' => ['required', 'string', 'max:255'],
            'primary_guardian.id_number' => ['nullable', 'string', 'max:255'],
            'primary_guardian.cell_number' => ['nullable', 'string', 'max:255'],
            'primary_guardian.relationship' => ['nullable', 'string', 'max:255'],
            'secondary_guardian.id' => ['nullable', 'integer', 'exists:guardians,id'],
            'secondary_guardian.first_names' => ['nullable', 'required_with:secondary_guardian.surname', 'string', 'max:255'],
            'secondary_guardian.surname' => ['nullable', 'required_with:secondary_guardian.first_names', 'string', 'max:255'],
            'secondary_guardian.id_number' => ['nullable', 'string', 'max:255'],
            'secondary_guardian.cell_number' => ['nullable', 'string', 'max:255'],
            'secondary_guardian.relationship' => ['nullable', 'string', 'max:255'],
            'health_condition' => ['nullable', 'string'],
            'emergency_transport_allowed' => ['boolean'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'starts_on' => ['nullable', 'date'],
            'is_reregistration' => ['boolean'],
            'status' => ['required', Rule::enum(ApplicationStatus::class)],
            'financial_agreement.payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'financial_agreement.amount_per_month' => ['required', 'numeric', 'min:0'],
            'financial_agreement.payment_starts_on' => ['nullable', 'date'],
            'declaration_accepted' => ['boolean'],
            'signed_on' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'learner.id.required' => 'Choose the existing child for this re-registration.',
        ];
    }
}
