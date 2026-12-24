<?php

namespace App\Http\Requests;

use App\Enums\EnrolmentItemKind;
use App\Models\EnrolmentItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEnrolmentItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $enrolmentItem = $this->route('enrolment_item');

        return $enrolmentItem instanceof EnrolmentItem
            && ($this->user()?->can('update', $enrolmentItem) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'amount' => filled($this->input('amount')) ? $this->input('amount') : null,
            'reregistration_amount' => filled($this->input('reregistration_amount')) ? $this->input('reregistration_amount') : null,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $enrolmentItem = $this->route('enrolment_item');
        $isPaid = $enrolmentItem instanceof EnrolmentItem
            && $enrolmentItem->kind === EnrolmentItemKind::Paid;

        return [
            'name' => ['required', 'string', 'max:255'],
            'amount' => [$isPaid ? 'required' : 'nullable', 'numeric', 'min:0'],
            'reregistration_amount' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }
}
