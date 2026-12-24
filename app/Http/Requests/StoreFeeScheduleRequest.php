<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\FeeSchedule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreFeeScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', FeeSchedule::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'school_class_id' => filled($this->input('school_class_id')) ? $this->input('school_class_id') : null,
            'due_day' => filled($this->input('due_day')) ? $this->input('due_day') : null,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'amount' => ['required', 'numeric', 'min:0'],
            'due_day' => ['nullable', 'integer', 'min:1', 'max:28'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || ! $this->boolean('is_active')) {
                    return;
                }

                $duplicateExists = FeeSchedule::query()
                    ->where('is_active', true)
                    ->where('academic_year_id', $this->integer('academic_year_id'))
                    ->where('payment_method', $this->string('payment_method')->toString())
                    ->when(
                        $this->filled('school_class_id'),
                        fn ($query) => $query->where('school_class_id', $this->integer('school_class_id')),
                        fn ($query) => $query->whereNull('school_class_id'),
                    )
                    ->exists();

                if ($duplicateExists) {
                    $validator->errors()->add('payment_method', 'An active fee schedule already exists for this year, class, and payment method.');
                }
            },
        ];
    }
}
