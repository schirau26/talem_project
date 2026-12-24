<?php

namespace App\Http\Requests;

use App\Enums\ReceivedPaymentMethod;
use App\Models\Learner;
use App\Models\Payment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Payment::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'guardian_id' => filled($this->input('guardian_id')) ? $this->input('guardian_id') : null,
            'reference' => filled($this->input('reference')) ? $this->input('reference') : null,
            'notes' => filled($this->input('notes')) ? $this->input('notes') : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'learner_id' => ['required', 'integer', 'exists:learners,id'],
            'guardian_id' => ['nullable', 'integer', 'exists:guardians,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', Rule::enum(ReceivedPaymentMethod::class)],
            'paid_on' => ['required', 'date'],
            'reference' => [
                Rule::requiredIf(fn (): bool => in_array($this->input('method'), [
                    ReceivedPaymentMethod::Eft->value,
                    ReceivedPaymentMethod::Card->value,
                ], true)),
                'nullable',
                'string',
                'max:255',
            ],
            'notes' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reference.required' => 'Enter the EFT or card reference.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['learner_id', 'guardian_id']) || ! $this->filled('guardian_id')) {
                    return;
                }

                $learner = Learner::query()->find($this->integer('learner_id'));

                if ($learner === null) {
                    return;
                }

                $linked = $learner->guardians()->whereKey($this->integer('guardian_id'))->exists();

                if (! $linked) {
                    $validator->errors()->add('guardian_id', 'Choose a guardian who is linked to this learner.');
                }
            },
        ];
    }
}
