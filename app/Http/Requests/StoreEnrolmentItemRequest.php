<?php

namespace App\Http\Requests;

use App\Models\EnrolmentItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreEnrolmentItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', EnrolmentItem::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'description' => filled($this->input('description')) ? $this->input('description') : null,
            'school_class_id' => filled($this->input('school_class_id')) ? $this->input('school_class_id') : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
        ];
    }
}
